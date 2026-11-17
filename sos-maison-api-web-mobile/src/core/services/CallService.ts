import { getEcho } from './EchoService';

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

const ICE_SERVERS: RTCIceServer[] = [{ urls: 'stun:stun.l.google.com:19302' }];

/**
 * Voice-only WebRTC session signaled over the same private Echo channel
 * used for mission messaging (whisper/client events), scoped to a single
 * mission — no backend endpoint needed. STUN only: may fail to connect on
 * real mobile networks with symmetric NAT (no TURN server yet).
 */
export class CallSession {
  private pc: RTCPeerConnection | null = null;
  private localStream: MediaStream | null = null;
  private remoteAudio: HTMLAudioElement;
  private pendingOffer: RTCSessionDescriptionInit | null = null;
  private pendingRemoteCandidates: RTCIceCandidateInit[] = [];
  private remoteDescriptionSet = false;

  state: CallState = 'idle';

  constructor(
    private missionId: number,
    private handlers: CallHandlers
  ) {
    this.remoteAudio = new Audio();
    this.remoteAudio.autoplay = true;
  }

  private setState(s: CallState) {
    this.state = s;
    this.handlers.onStateChange(s);
  }

  private channel() {
    const echo = getEcho();
    if (!echo) throw new Error('Connexion temps réel indisponible.');
    return echo.private(`mission.${this.missionId}`);
  }

  listen() {
    const channel = this.channel();
    channel.listenForWhisper('call-offer', (payload: OfferPayload) => this.handleOffer(payload));
    channel.listenForWhisper('call-answer', (payload: AnswerPayload) => this.handleAnswer(payload));
    channel.listenForWhisper('call-ice-candidate', (payload: IceCandidatePayload) => this.handleRemoteIce(payload));
    channel.listenForWhisper('call-hangup', () => this.endCall(false));
  }

  stopListening() {
    const echo = getEcho();
    if (!echo) return;
    const channel = echo.private(`mission.${this.missionId}`);
    channel.stopListeningForWhisper('call-offer');
    channel.stopListeningForWhisper('call-answer');
    channel.stopListeningForWhisper('call-ice-candidate');
    channel.stopListeningForWhisper('call-hangup');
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
      this.handlers.onError?.('Impossible de démarrer l\'appel (accès au micro refusé ?).');
      this.endCall(false);
    }
  }

  private handleOffer(payload: OfferPayload) {
    if (this.state !== 'idle' || !payload?.sdp) return;
    this.pendingOffer = payload.sdp;
    this.setState('ringing');
  }

  async acceptCall() {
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
      this.handlers.onError?.('Impossible de répondre à l\'appel (accès au micro refusé ?).');
      this.endCall(true);
    }
  }

  declineCall() {
    this.channel().whisper('call-hangup', {});
    this.pendingOffer = null;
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
    this.setState('idle');
  }
}
