import Alpine from 'alpinejs';
import { Html5Qrcode } from 'html5-qrcode';

window.Alpine = Alpine;

function generateUuid() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });
}

window.musyScanner = function musyScanner(config) {
    return {
        participantsUrl: config.participantsUrl,
        storeUrl: config.storeUrl,
        pingUrl: config.pingUrl,
        csrfToken: config.csrfToken,

        online: true,
        pingFailures: 0,
        pingTimer: null,

        participants: [],
        groups: [],
        positions: [],
        filterGroupId: '',
        filterPosition: '',
        searchQuery: '',
        representedBy: '',
        representedParticipantId: '',
        delegatePickerOpen: false,
        delegateSearch: '',
        nonTargetInfo: null,
        groupPreviewGroupId: null,
        groupPreviewGroupName: '',
        loadingData: false,

        cameraError: '',
        scanner: null,
        cameraPaused: false,
        lastScanCode: '',
        lastScanAt: 0,

        banner: null,
        bannerTimer: null,
        confirmUpgrade: null,
        failedRequest: null,
        submitting: false,

        init() {
            this.loadParticipants();
            this.startCamera();
            this.pingTimer = setInterval(() => this.checkPing(), 5000);
        },

        get filteredParticipants() {
            const q = this.searchQuery.trim().toLowerCase();

            return this.participants.filter((p) => {
                if (this.filterGroupId && String(p.group_id) !== String(this.filterGroupId)) {
                    return false;
                }
                if (this.filterPosition && p.position_name !== this.filterPosition) {
                    return false;
                }
                if (q) {
                    return p.name.toLowerCase().includes(q) || p.member_code.toLowerCase().includes(q);
                }
                return true;
            });
        },

        async loadParticipants() {
            this.loadingData = true;
            try {
                const res = await fetch(this.participantsUrl, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                this.participants = data.participants || [];
                this.groups = data.filters?.groups || [];
                this.positions = data.filters?.positions || [];
            } catch {
                // Handled by ping monitor
            } finally {
                this.loadingData = false;
            }
        },

        async checkPing() {
            try {
                const res = await fetch(this.pingUrl, {
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    throw new Error('ping_failed');
                }
                const wasOffline = !this.online;
                this.pingFailures = 0;
                this.online = true;

                if (wasOffline) {
                    this.resumeCamera();
                    this.loadParticipants();
                }
            } catch {
                this.pingFailures += 1;
                if (this.pingFailures >= 2 && this.online) {
                    this.online = false;
                    this.pauseCamera();
                }
            }
        },

        async startCamera() {
            if (!document.getElementById('qr-reader')) {
                return;
            }
            try {
                this.scanner = new Html5Qrcode('qr-reader');
                await this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => this.onQrDecoded(decodedText),
                    () => {}
                );
            } catch {
                this.cameraError = 'Kamera tidak dapat diakses. Periksa izin kamera atau gunakan pencarian manual di bawah.';
            }
        },

        pauseCamera() {
            if (this.scanner && !this.cameraPaused) {
                try {
                    this.scanner.pause(true);
                    this.cameraPaused = true;
                } catch {
                    // Ignore if not running
                }
            }
        },

        resumeCamera() {
            if (this.scanner && this.cameraPaused) {
                try {
                    this.scanner.resume();
                    this.cameraPaused = false;
                } catch {
                    // Ignore
                }
            }
        },

        onQrDecoded(rawText) {
            if (!this.online || this.submitting) {
                return;
            }

            const code = String(rawText || '').trim();
            if (!code) {
                return;
            }

            const now = Date.now();
            if (code === this.lastScanCode && now - this.lastScanAt < 3000) {
                return;
            }

            this.lastScanCode = code;
            this.lastScanAt = now;

            const known = this.participants.find((p) => p.member_code === code);
            if (known && known.status === 'excused') {
                this.confirmUpgrade = {
                    participant: known,
                    memberCode: code,
                };
                return;
            }

            this.submitAttendance({
                client_uuid: generateUuid(),
                status: 'present',
                source: 'qr',
                member_code: code,
                scanned_at: new Date().toISOString(),
            });
        },

        confirmUpgradeToPresent() {
            if (!this.confirmUpgrade) {
                return;
            }
            const code = this.confirmUpgrade.memberCode;
            this.confirmUpgrade = null;

            this.submitAttendance({
                client_uuid: generateUuid(),
                status: 'present',
                source: 'qr',
                member_code: code,
                scanned_at: new Date().toISOString(),
            });
        },

        recordManual(participant, status) {
            if (!this.online || this.submitting) {
                return;
            }

            this.submitAttendance({
                client_uuid: generateUuid(),
                status,
                source: 'manual',
                meeting_participant_id: participant.id,
                represented_by: this.representedBy.trim() || null,
                represented_participant_id: this.representedParticipantId ? Number(this.representedParticipantId) : null,
                scanned_at: new Date().toISOString(),
            });
        },

        get groupPreviewList() {
            if (!this.groupPreviewGroupId) {
                return [];
            }

            return this.participants.filter((p) => Number(p.group_id) === Number(this.groupPreviewGroupId));
        },

        get groupPreviewStats() {
            const list = this.groupPreviewList;
            const present = list.filter((p) => p.status === 'present').length;
            const excused = list.filter((p) => p.status === 'excused').length;

            return {
                total: list.length,
                present,
                excused,
                pending: list.length - present - excused,
            };
        },

        get delegateTargetOptions() {
            const currentId = this.banner?.participant?.id;
            const q = this.delegateSearch.trim().toLowerCase();

            return this.participants.filter((p) => {
                if (currentId && p.id === currentId) {
                    return false;
                }
                if (!q) {
                    return true;
                }

                return (p.name || '').toLowerCase().includes(q)
                    || (p.position_name || '').toLowerCase().includes(q)
                    || (p.group_name || '').toLowerCase().includes(q);
            });
        },

        recordDelegateForTarget(targetParticipant) {
            const delegate = this.banner?.participant;
            if (!delegate || this.submitting) {
                return;
            }

            this.delegatePickerOpen = false;
            this.delegateSearch = '';

            this.submitAttendance({
                client_uuid: generateUuid(),
                status: 'present',
                source: 'manual',
                meeting_participant_id: targetParticipant.id,
                represented_participant_id: delegate.id,
                scanned_at: new Date().toISOString(),
            });
        },

        recordNonTargetDelegate(targetParticipant) {
            if (!this.nonTargetInfo || this.submitting) {
                return;
            }

            const label = `${this.nonTargetInfo.name} (${this.nonTargetInfo.position_name})`;
            this.nonTargetInfo = null;

            this.submitAttendance({
                client_uuid: generateUuid(),
                status: 'present',
                source: 'manual',
                meeting_participant_id: targetParticipant.id,
                represented_by: label,
                scanned_at: new Date().toISOString(),
            });
        },

        retryFailed() {
            if (!this.failedRequest) {
                return;
            }
            const payload = this.failedRequest;
            this.failedRequest = null;
            this.submitAttendance(payload);
        },

        async submitAttendance(payload) {
            this.submitting = true;
            this.failedRequest = null;

            try {
                const res = await fetch(this.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (!res.ok) {
                    if (data.non_target_participant) {
                        this.nonTargetInfo = data.non_target_participant;
                        this.groupPreviewGroupId = data.non_target_participant.group_id;
                        this.groupPreviewGroupName = data.non_target_participant.group_name;
                        this.showBanner('info', `${data.non_target_participant.name} bukan target pertemuan.`);
                    } else {
                        this.nonTargetInfo = null;
                        this.showBanner('error', data.message || 'Presensi ditolak.');
                    }

                    return;
                }

                this.nonTargetInfo = null;

                if (data.participant) {
                    const idx = this.participants.findIndex((p) => p.id === data.participant.id);
                    if (idx !== -1 && data.attendance) {
                        this.participants[idx].status = data.attendance.status;
                        this.participants[idx].represented_by = data.attendance.represented_by;
                        this.participants[idx].represented_participant_id = data.attendance.represented_participant_id;
                        this.participants[idx].delegate_label = data.attendance.delegate_label;
                    }
                    if (data.participant.group_id) {
                        this.groupPreviewGroupId = data.participant.group_id;
                        this.groupPreviewGroupName = data.participant.group_name;
                    }
                }

                if (data.outcome === 'unchanged') {
                    this.showBanner('info', `${data.message} (sudah tercatat)`, data.participant);
                } else {
                    this.showBanner('success', data.message, data.participant);
                }

                this.representedBy = '';
                this.representedParticipantId = '';
            } catch {
                this.failedRequest = payload;
                this.showBanner('error', 'Gagal, ulangi.');
            } finally {
                this.submitting = false;
            }
        },

        showBanner(type, message, participant = null) {
            this.banner = { type, message, participant };
            if (this.bannerTimer) {
                clearTimeout(this.bannerTimer);
            }
            this.bannerTimer = setTimeout(() => {
                this.banner = null;
            }, 4000);
        },
    };
};

Alpine.start();
