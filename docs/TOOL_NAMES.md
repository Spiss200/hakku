# Nama Sembilan Tool Agen — HAKKU

Disalin persis dari nilai `name()` pada kelas tool di `app/Agents/Tools/*.php` yang dirender verbatim pada kolom **Langkah** di panel `agent-log.blade.php` (`{{ $entry['tool'] ?? '-' }}`):

1. `parse_evidence`
2. `mask_sensitive`
3. `classify_dispute`
4. `load_rule_pack`
5. `check_required_proofs`
6. `draft_complaint`
7. `verify_citations`
8. `schedule_deadline`
9. `send_via_user`

> **Terverifikasi visual (30 Des 2026):** Dicocokkan langsung pada panel `"Lihat detail teknis"` → `"Riwayat kerja AI"` (`9 langkah`) di **`https://hakku.my.id/kasus/HK-2026-0004`** (tangkapan layar `docs/screenshots/g7-tool-log.png`). Seluruh 9 nama tool tampil persis sesuai daftar di atas. *(Catatan: pada `HK-2026-0001`, panel ini saat diperiksa menampilkan `0 langkah`.)*
