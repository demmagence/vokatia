import { compressImage, formatBytes, replaceInputFile } from './image';

/**
 * Form jurnal harian: memilih CP dan membagi durasi kerja ke setiap CP.
 *
 * Validasi di sini hanya untuk kenyamanan pengguna; aturan yang sama
 * divalidasi ulang di server oleh JournalService::normalizeAllocations().
 *
 * @param {{duration: number, allocations: Array<{id: number, hours: number}>, competencies: Array<{id: number, code: string, title: string}>}} config
 */
export function journalForm(config) {
    return {
        duration: Number(config.duration) || 0,
        rows: config.allocations.map((row) => ({ id: Number(row.id), hours: Number(row.hours) })),
        competencies: config.competencies,
        evidencePreview: null,
        evidenceInfo: '',

        get total() {
            return Math.round(this.rows.reduce((sum, row) => sum + (Number(row.hours) || 0), 0) * 10) / 10;
        },

        get remaining() {
            return Math.round((this.duration - this.total) * 10) / 10;
        },

        get isBalanced() {
            return this.rows.length > 0 && Math.abs(this.remaining) < 0.05;
        },

        isSelected(id) {
            return this.rows.some((row) => row.id === id);
        },

        competency(id) {
            return this.competencies.find((item) => item.id === id);
        },

        /**
         * Memilih/membatalkan CP. CP baru otomatis diberi sisa jam yang belum dialokasikan.
         */
        toggle(id) {
            if (this.isSelected(id)) {
                this.rows = this.rows.filter((row) => row.id !== id);
                return;
            }

            if (this.rows.length >= 5) {
                return;
            }

            this.rows.push({ id, hours: Math.max(0, this.remaining) });
        },

        /**
         * Membagi durasi secara merata ke semua CP terpilih (sisa pembulatan ke CP pertama).
         */
        distributeEvenly() {
            if (this.rows.length === 0) {
                return;
            }

            const share = Math.floor((this.duration / this.rows.length) * 2) / 2;
            this.rows.forEach((row) => (row.hours = share));
            this.rows[0].hours = Math.round((this.rows[0].hours + this.remaining) * 10) / 10;
        },

        async onEvidenceSelected(event) {
            const input = event.target;
            const original = input.files[0];
            if (!original) {
                return;
            }

            const compressed = await compressImage(original);
            replaceInputFile(input, compressed);

            this.evidencePreview = URL.createObjectURL(compressed);
            this.evidenceInfo = `${formatBytes(original.size)} → ${formatBytes(compressed.size)}`;
        },
    };
}
