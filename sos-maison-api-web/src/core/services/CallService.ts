import { getEcho } from './EchoService';
import i18n from '@/core/plugins/i18n';

const t = (key: string) => i18n.global.t(key);

export type CallState = 'idle' | 'calling' | 'ringing' | 'in-call';

interface OfferPayload {
  sdp: RTCSessionDescriptionInit;
}
interface AnswerPayload {
  sdp: RTCSessionDescriptionInit;
}
interface IceCandidatePayload {
  candidate: RTCIceCandidateInit;
}

export interface CallHandlers {
  onStateChange: (state: CallState) => void;
  onError?: (message: string) => void;
}

// STUN alone fails to connect under symmetric NAT (confirmed repeatedly on
// real mobile networks — calls would connect then auto-hangup after the
// ICE negotiation timeout, ~30-45s). Open Relay Project's public TURN
// server is a free, no-signup fallback for relaying media when a direct
// P2P path can't be found; swap for a self-hosted/paid TURN in production.
const ICE_SERVERS: RTCIceServer[] = [
  { urls: 'stun:stun.l.google.com:19302' },
  { urls: 'turn:openrelay.metered.ca:80', username: 'openrelayproject', credential: 'openrelayproject' },
  { urls: 'turn:openrelay.metered.ca:443', username: 'openrelayproject', credential: 'openrelayproject' },
  {
    urls: 'turn:openrelay.metered.ca:443?transport=tcp',
    username: 'openrelayproject',
    credential: 'openrelayproject',
  },
];

/**
 * Voice-only WebRTC session signaled over the same private Echo channel
 * used for mission messaging (whisper/client events), scoped to a single
 * mission — no backend endpoint needed.
 */
export class CallSession {
  private pc: RTCPeerConnection | null = null;
  private localStream: MediaStream | null = null;
  private remoteAudio: HTMLAudioElement;
  private pendingOffer: RTCSessionDescriptionInit | null = null;
  private pendingRemoteCandidates: RTCIceCandidateInit[] = [];
  private remoteDescriptionSet = false;
  // Set when acceptCall() is invoked on a session that never received an
  // offer (e.g. a fresh session after the app process was killed and
  // restarted) — we ask the caller to resend it, then finish accepting
  // automatically once it arrives instead of leaving the tap dead.
  private awaitingOfferForAutoAccept = false;

  state: CallState = 'idle';

  constructor(
    private missionId: number,
    private handlers: CallHandlers
  ) {
    this.remoteAudio = new Audio();
    this.remoteAudio.autoplay = true;
  }

  /** Lets a session's error-reporting target be updated after construction. */
  setOnError(onError?: (message: string) => void) {
    this.handlers.onError = onError;
  }

  private setState(s: CallState) {
    this.state = s;
    this.handlers.onStateChange(s);
  }

  private channel() {
    const echo = getEcho();
    if (!echo) throw new Error(t('common.realtimeUnavailable'));
    return echo.private(`mission.${this.missionId}`);
  }

  listen() {
    const channel = this.channel();
    channel.listenForWhisper('call-offer', (payload: OfferPayload) => this.handleOffer(payload));
    channel.listenForWhisper('call-offer-request', () => this.resendOfferIfCalling());
    channel.listenForWhisper('call-answer', (payload: AnswerPayload) => this.handleAnswer(payload));
    channel.listenForWhisper('call-ice-candidate', (payload: IceCandidatePayload) => this.handleRemoteIce(payload));
    channel.listenForWhisper('call-hangup', () => this.endCall(false));
  }

  stopListening() {
    const echo = getEcho();
    if (!echo) return;
    const channel = echo.private(`mission.${this.missionId}`);
    channel.stopListeningForWhisper('call-offer');
    channel.stopListeningForWhisper('call-offer-request');
    channel.stopListeningForWhisper('call-answer');
    channel.stopListeningForWhisper('call-ice-candidate');
    channel.stopListeningForWhisper('call-hangup');
  }

  /**
   * Replies to a callee that asked us to resend our offer (see acceptCall())
   * — only meaningful while we're still actively waiting as the caller.
   */
  private resendOfferIfCalling() {
    if (this.state === 'calling' && this.pc?.localDescription) {
      this.channel().whisper('call-offer', { sdp: this.pc.localDescription });
    }
  }

  private async createPeerConnection() {
    const pc = new RTCPeerConnection({ iceServers: ICE_SERVERS });
    this.pc = pc;

    pc.onicecandidate = (e) => {
      if (e.candidate) {
        this.channel().whisper('call-ice-candidate', { candidate: e.candidate.toJSON() });
      }
    };
    pc.ontrack = (e) => {
      this.remoteAudio.srcObject = e.streams[0];
    };
    pc.onconnectionstatechange = () => {
      if (['disconnected', 'failed', 'closed'].includes(pc.connectionState)) {
        this.endCall(false);
      }
    };

    this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true });
    this.localStream.getTracks().forEach((t) => pc.addTrack(t, this.localStream!));
  }

  async startCall() {
    try {
      this.setState('calling');
      await this.createPeerConnection();
      const offer = await this.pc!.createOffer();
      await this.pc!.setLocalDescription(offer);
      this.channel().whisper('call-offer', { sdp: offer });
    } catch {
      this.handlers.onError?.(t('call.startFailed'));
      this.endCall(false);
    }
  }

  private handleOffer(payload: OfferPayload) {
    if (!payload?.sdp) return;
    if (this.awaitingOfferForAutoAccept) {
      // We asked the caller to resend because this session had no offer on
      // file (e.g. created fresh after a cold app restart) — finish the
      // accept the user already requested instead of just starting to ring.
      this.awaitingOfferForAutoAccept = false;
      this.pendingOffer = payload.sdp;
      this.doAccept();
      return;
    }
    if (this.state !== 'idle') return;
    this.pendingOffer = payload.sdp;
    this.setState('ringing');
  }

  async acceptCall() {
    if (!this.pendingOffer) {
      // No offer on file — most likely this CallSession was just created
      // (app process was killed and restarted, then the user tapped
      // Accepter on the native notification before Echo delivered the
      // original whisper to this fresh instance). Ask the caller to resend
      // it instead of silently doing nothing.
      this.awaitingOfferForAutoAccept = true;
      try {
        this.channel().whisper('call-offer-request', {});
      } catch {
        // Realtime connection not ready yet — nothing more we can do here.
      }
      return;
    }
    await this.doAccept();
  }

  private async doAccept() {
    if (!this.pendingOffer) return;
    try {
      await this.createPeerConnection();
      await this.pc!.setRemoteDescription(this.pendingOffer);
      this.remoteDescriptionSet = true;
      await this.flushPendingCandidates();
      const answer = await this.pc!.createAnswer();
      await this.pc!.setLocalDescription(answer);
      this.channel().whisper('call-answer', { sdp: answer });
      this.setState('in-call');
    } catch {
      this.handlers.onError?.(t('call.answerFailed'));
      this.endCall(true);
    }
  }

  declineCall() {
    this.channel().whisper('call-hangup', {});
    this.pendingOffer = null;
    this.awaitingOfferForAutoAccept = false;
    this.setState('idle');
  }

  private async handleAnswer(payload: AnswerPayload) {
    if (!this.pc || !payload?.sdp) return;
    await this.pc.setRemoteDescription(payload.sdp);
    this.remoteDescriptionSet = true;
    await this.flushPendingCandidates();
    this.setState('in-call');
  }

  private async handleRemoteIce(payload: IceCandidatePayload) {
    if (!payload?.candidate) return;
    if (!this.pc || !this.remoteDescriptionSet) {
      this.pendingRemoteCandidates.push(payload.candidate);
      return;
    }
    await this.pc.addIceCandidate(payload.candidate);
  }

  private async flushPendingCandidates() {
    const queued = this.pendingRemoteCandidates;
    this.pendingRemoteCandidates = [];
    for (const candidate of queued) {
      await this.pc!.addIceCandidate(candidate);
    }
  }

  endCall(notifyPeer: boolean) {
    if (notifyPeer && this.state !== 'idle') {
      try {
        this.channel().whisper('call-hangup', {});
      } catch {
        // best-effort — channel may already be gone
      }
    }
    this.pc?.close();
    this.pc = null;
    this.localStream?.getTracks().forEach((t) => t.stop());
    this.localStream = null;
    this.remoteAudio.srcObject = null;
    this.pendingOffer = null;
    this.pendingRemoteCandidates = [];
    this.remoteDescriptionSet = false;
    this.awaitingOfferForAutoAccept = false;
    this.setState('idle');
  }
}
