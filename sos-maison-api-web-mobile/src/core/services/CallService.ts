import { getEcho } from './EchoService';
import i18n from '@/core/plugins/i18n';

const t = (key: string) => i18n.global.t(key);

export type CallState = 'idle' | 'calling' | 'ringing' | 'in-call';

interface OfferPayload {
  sdp: RTCSessionDescriptionInit;
  video?: boolean;
}
interface AnswerPayload {
  sdp: RTCSessionDescriptionInit;
}
interface IceCandidatePayload {
  candidate: RTCIceCandidateInit;
}

/** Everything the call UI needs, re-emitted as a new object on each change. */
export interface CallInfo {
  missionId: number;
  artisanId: number;
  state: CallState;
  video: boolean;
  localStream: MediaStream | null;
  remoteStream: MediaStream | null;
  micOn: boolean;
  cameraOn: boolean;
  remoteCameraOn: boolean;
}

export interface CallHandlers {
  onChange: (info: CallInfo) => void;
  /** True when another call is already going on. */
  isBusy: () => boolean;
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

const NO_ANSWER_MS = 45_000;

/**
 * Voice or video WebRTC session signaled over the private Echo channel of
 * one mission thread (whisper/client events) — so an artisan only ever
 * reaches the client they're chatting with. No backend endpoint needed.
 */
export class CallSession {
  private pc: RTCPeerConnection | null = null;
  private localStream: MediaStream | null = null;
  private remoteStream: MediaStream | null = null;
  private remoteAudio: HTMLAudioElement;
  private pendingOffer: RTCSessionDescriptionInit | null = null;
  private pendingRemoteCandidates: RTCIceCandidateInit[] = [];
  private remoteDescriptionSet = false;
  // Set when acceptCall() is invoked on a session that never received an
  // offer (e.g. a fresh session after the app process was killed and
  // restarted) — we ask the caller to resend it, then finish accepting
  // automatically once it arrives instead of leaving the tap dead.
  private awaitingOfferForAutoAccept = false;
  private noAnswerTimer: number | undefined;
  private video = false;
  private micOn = true;
  private cameraOn = false;
  private remoteCameraOn = true;

  state: CallState = 'idle';

  /**
   * @param facing camera to open first: the client shows the problem (back
   *   camera), the artisan shows themselves (front camera).
   * @param canReceive false while only we may start the call.
   */
  constructor(
    readonly missionId: number,
    readonly artisanId: number,
    private facing: 'user' | 'environment',
    public canReceive: boolean,
    private handlers: CallHandlers
  ) {
    this.remoteAudio = new Audio();
    this.remoteAudio.autoplay = true;
  }

  /** Lets a session's error-reporting target be updated after construction. */
  setOnError(onError?: (message: string) => void) {
    this.handlers.onError = onError;
  }

  private emit() {
    this.handlers.onChange({
      missionId: this.missionId,
      artisanId: this.artisanId,
      state: this.state,
      video: this.video,
      localStream: this.localStream,
      remoteStream: this.remoteStream,
      micOn: this.micOn,
      cameraOn: this.cameraOn,
      remoteCameraOn: this.remoteCameraOn,
    });
  }

  private setState(s: CallState) {
    this.state = s;
    window.clearTimeout(this.noAnswerTimer);
    this.emit();
  }

  private channel() {
    const echo = getEcho();
    if (!echo) throw new Error(t('common.realtimeUnavailable'));
    return echo.private(`mission.${this.missionId}.artisan.${this.artisanId}`);
  }

  listen() {
    const channel = this.channel();
    channel.listenForWhisper('call-offer', (payload: OfferPayload) => this.handleOffer(payload));
    channel.listenForWhisper('call-offer-request', () => this.resendOfferIfCalling());
    channel.listenForWhisper('call-answer', (payload: AnswerPayload) => this.handleAnswer(payload));
    channel.listenForWhisper('call-ice-candidate', (payload: IceCandidatePayload) => this.handleRemoteIce(payload));
    channel.listenForWhisper('call-camera', (payload: { on: boolean }) => {
      this.remoteCameraOn = payload.on;
      this.emit();
    });
    channel.listenForWhisper('call-busy', () => {
      if (this.state !== 'calling') return;
      this.handlers.onError?.(t('call.busy'));
      this.endCall(false);
    });
    channel.listenForWhisper('call-hangup', () => this.endCall(false));
  }

  stopListening() {
    if (!getEcho()) return;
    const channel = this.channel();
    ['call-offer', 'call-offer-request', 'call-answer', 'call-ice-candidate', 'call-camera', 'call-busy', 'call-hangup']
      .forEach((event) => channel.stopListeningForWhisper(event));
  }

  /**
   * Replies to a callee that asked us to resend our offer (see acceptCall())
   * — only meaningful while we're still actively waiting as the caller.
   */
  private resendOfferIfCalling() {
    if (this.state === 'calling' && this.pc?.localDescription) {
      this.channel().whisper('call-offer', { sdp: this.pc.localDescription, video: this.video });
    }
  }

  private videoConstraints(): MediaTrackConstraints {
    return { facingMode: this.facing, width: { ideal: 640 }, height: { ideal: 480 } };
  }

  /** Falls back to voice when there's no camera or it was refused. */
  private async openMedia(): Promise<MediaStream> {
    if (this.video) {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: this.videoConstraints() });
        this.cameraOn = true;
        return stream;
      } catch {
        this.cameraOn = false;
        this.handlers.onError?.(t('call.cameraUnavailable'));
      }
    }
    return navigator.mediaDevices.getUserMedia({ audio: true });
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
      this.remoteStream = e.streams[0];
      this.remoteAudio.srcObject = e.streams[0];
      this.emit();
    };
    pc.onconnectionstatechange = () => {
      if (['disconnected', 'failed', 'closed'].includes(pc.connectionState)) {
        this.endCall(false);
      }
    };

    const stream = await this.openMedia();
    if (this.pc !== pc) {
      // Hung up while the permission prompt was still open.
      stream.getTracks().forEach((track) => track.stop());
      throw new Error('call ended');
    }
    this.localStream = stream;
    stream.getTracks().forEach((track) => pc.addTrack(track, stream));
    this.emit();
  }

  async startCall(video = false) {
    if (this.state !== 'idle' || this.handlers.isBusy()) return;
    this.video = video;
    this.setState('calling');
    try {
      await this.createPeerConnection();
      // Still ask for their video when we have none to send.
      if (video && !this.cameraOn) this.pc!.addTransceiver('video', { direction: 'recvonly' });
      const offer = await this.pc!.createOffer();
      await this.pc!.setLocalDescription(offer);
      this.channel().whisper('call-offer', { sdp: offer, video });
      this.noAnswerTimer = window.setTimeout(() => {
        this.handlers.onError?.(t('call.noAnswer'));
        this.endCall(true);
      }, NO_ANSWER_MS);
    } catch {
      if ((this.state as CallState) !== 'calling') return;
      this.handlers.onError?.(t('call.startFailed'));
      this.endCall(false);
    }
  }

  private handleOffer(payload: OfferPayload) {
    if (!payload?.sdp || !this.canReceive) return;
    if (this.awaitingOfferForAutoAccept) {
      // We asked the caller to resend because this session had no offer on
      // file (e.g. created fresh after a cold app restart) — finish the
      // accept the user already requested instead of just starting to ring.
      this.awaitingOfferForAutoAccept = false;
      this.pendingOffer = payload.sdp;
      this.video = !!payload.video;
      this.doAccept();
      return;
    }
    if (this.state !== 'idle') return;
    if (this.handlers.isBusy()) {
      this.channel().whisper('call-busy', {});
      return;
    }
    this.pendingOffer = payload.sdp;
    this.video = !!payload.video;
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
      this.announceCamera();
    } catch {
      if (!this.pc) return;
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
    if (!this.pc || this.state !== 'calling' || !payload?.sdp) return;
    await this.pc.setRemoteDescription(payload.sdp);
    this.remoteDescriptionSet = true;
    await this.flushPendingCandidates();
    this.setState('in-call');
    this.announceCamera();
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

  private announceCamera() {
    if (this.video) this.channel().whisper('call-camera', { on: this.cameraOn });
  }

  toggleMic() {
    this.micOn = !this.micOn;
    this.localStream?.getAudioTracks().forEach((track) => { track.enabled = this.micOn; });
    this.emit();
  }

  toggleCamera() {
    const tracks = this.localStream?.getVideoTracks() ?? [];
    if (!tracks.length) return;
    this.cameraOn = !this.cameraOn;
    tracks.forEach((track) => { track.enabled = this.cameraOn; });
    this.announceCamera();
    this.emit();
  }

  /** Switches between the front and back cameras without dropping the call. */
  async flipCamera() {
    const pc = this.pc;
    const current = this.localStream?.getVideoTracks()[0];
    const sender = pc?.getSenders().find((s) => s.track === current);
    if (!current || !sender) return;

    const previous = this.facing;
    this.facing = previous === 'user' ? 'environment' : 'user';
    // Most phones can't open both cameras at once: release this one first.
    current.stop();
    let stream: MediaStream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: this.videoConstraints() });
    } catch {
      this.facing = previous;
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: this.videoConstraints() });
      } catch {
        this.cameraOn = false;
        this.announceCamera();
        this.emit();
        return;
      }
    }

    const track = stream.getVideoTracks()[0];
    if (this.pc !== pc || !this.localStream) {
      track.stop();
      return;
    }
    track.enabled = this.cameraOn;
    await sender.replaceTrack(track);
    this.localStream = new MediaStream([...this.localStream.getAudioTracks(), track]);
    this.emit();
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
    this.localStream?.getTracks().forEach((track) => track.stop());
    this.localStream = null;
    this.remoteStream = null;
    this.remoteAudio.srcObject = null;
    this.pendingOffer = null;
    this.pendingRemoteCandidates = [];
    this.remoteDescriptionSet = false;
    this.awaitingOfferForAutoAccept = false;
    this.micOn = true;
    this.cameraOn = false;
    this.remoteCameraOn = true;
    this.setState('idle');
  }
}
