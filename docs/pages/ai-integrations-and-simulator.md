# Dokumentasi Halaman: Pusat Model 9Router, Integrasi Kanal & Simulator Siklus

Dokumen ini mengikuti struktur wajib 12 bagian sesuai `README.md` §7.13.

## 1. Informasi
* **Role:** `super_admin` (Pusat Model & Integrasi Kanal), `super_admin` & `pm` (Simulator Siklus), seluruh peran terautentikasi (kode pairing pribadi)
* **Menu:** `Pusat Model` (`/ai-center`), `Integrasi Kanal` (`/integrations`), Tombol Topbar `Simulator Siklus`
* **Halaman:** `AiControlCenterPage.tsx`, `IntegrationsHubPage.tsx`, `DemoSimulatorDrawer.tsx`
* **Route:** `/ai-center`, `/integrations`

## 2. Tujuan Halaman
Memberikan kendali terpusat bagi Super Admin untuk mengatur katalog 215+ model 9Router pada 6 agen spesialis beserta versi prompt dan log telemetri, mengelola konektor Bot Telegram/WhatsApp serta webhook GitHub/GitLab lengkap dengan fitur kirim ulang 1 klik, serta menyediakan panel simulasi siklus harian 04:00–17:00 WIB di Topbar.

## 3. Components
* `features/ai-center`: `AiControlCenterView.tsx`, `AgentConfigSection.tsx`, `PromptAndLogsSection.tsx`
* `features/integrations`: `IntegrationsHubView.tsx`, `ChannelsAndPairingSection.tsx`, `WebhookLogsTable.tsx`
* `features/demo-simulator`: `DemoSimulatorDrawer.tsx`
* `shared/components/layout`: `PageTemplate.tsx`, `FormSectionTemplate.tsx`
* `shared/components/ui`: `StatePanel.tsx`, `Modal.tsx`, `Button.tsx`, `FormActions.tsx`, `Spinner.tsx`

## 4. API
* `GET /api/v1/ai/providers`, `POST /api/v1/ai/providers/sync-models`
* `GET /api/v1/ai/configs`, `PUT /api/v1/ai/configs/{agentKey}`
* `GET /api/v1/ai/prompts`, `POST /api/v1/ai/prompts`, `PATCH /api/v1/ai/prompts/{promptId}/activate`
* `GET /api/v1/ai/logs`, `GET /api/v1/ai/memories`
* `GET /api/v1/integrations/channels`, `PUT /api/v1/integrations/channels/{channelId}`, `POST /api/v1/integrations/channels/{channelId}/test`
* `POST /api/v1/integrations/pairing-code`, `GET /api/v1/integrations/identities`
* `GET /api/v1/integrations/logs`, `POST /api/v1/integrations/logs/{logId}/replay`
* `GET /api/v1/demo/state`, `POST /api/v1/demo/simulate-{0400|git-pr|1200|1700|burnout|reset}`

## 5. Technical Flow
1. Pengguna membuka `/ai-center` atau `/integrations` → `ProtectedRoute` memverifikasi izin granular `manage_ai` atau `manage_integrations` dari array `user.permissions`.
2. Perubahan model agen atau versi prompt divalidasi oleh skema Zod, dikirim melalui `useMutation`, disimpan atomik di MySQL dengan pencatatan ke `security_audit_logs`, lalu menginvalidasi query terkait.
3. Pada `/integrations`, admin dapat menekan `Uji Koneksi Kanal` atau `Kirim Ulang Webhook` yang memicu pengiriman ulang dengan `idempotency_key` baru dan memperbarui tabel `integration_webhook_logs`.
4. Pada Topbar, pengguna berizin `run_demo_simulator` dapat membuka `Simulator Siklus` dan mengeksekusi tahapan `04:00` → `PR GitHub` → `12:00` → `17:00` → `Pindai Beban Kerja` → `Atur Ulang Data Simulasi`.

## 6. State Management
* **Server State:** TanStack Query (`useAiProviderQuery`, `useAiAgentConfigsQuery`, `useAiPromptsQuery`, `useAiLogsQuery`, `useIntegrationChannelsQuery`, `useChannelIdentitiesQuery`, `useWebhookLogsQuery`, `useDemoStateQuery`)
* **Form State:** React Hook Form + Zod (`updateAiAgentSchema`, `createAiPromptSchema`, `generatePairingSchema`)
* **Global State:** Zustand (`useAuthStore`, `useToastStore`) + `AuthProvider` (`useAuthContext`)
* **Local UI State:** Halaman paginasi tabel log, buka/tutup modal edit agen, dan buka/tutup drawer simulator

## 7. Metadata
* `/ai-center`: `<title>Pusat Model 9Router — ChronoDesk</title>`
* `/integrations`: `<title>Integrasi Kanal & Repositori — ChronoDesk</title>`

## 8. Permission
* `/ai-center`: wajib memiliki permission granular `manage_ai` (selain itu dialihkan ke `/forbidden`).
* `/integrations`: wajib memiliki permission granular `manage_integrations` (selain itu dialihkan ke `/forbidden`).
* `Simulator Siklus`: hanya dirender bila pengguna memiliki permission `run_demo_simulator`.

## 9. Loading Strategy
* Memakai `StatePanel` (`variant="loading"`) pada pemuatan halaman utama dan `<Spinner />` pada tabel log berhalaman, serta menonaktifkan tombol selama mutasi berjalan.

## 10. Error Strategy
* Ditangani terpusat oleh `shared/utils/error-handler.ts` (`401` otomatis membersihkan sesi dan mengarahkan ke `/login`, `403` ke `/forbidden`, `422` ke pesan field form, dan `500` menampilkan toast + `StatePanel` tombol `Muat Ulang Data`).

## 11. Catatan Implementasi
* Seluruh halaman mematuhi batas maksimal kedalaman 2 kartu, palet `#F8F7F4` / `#0F4C5C`, angka `tabular-nums`, dan nol istilah terlarang anti-slop.

## 12. Changelog
* **2026-12-26 (v1.0):** Implementasi penuh halaman Pusat Model 9Router, Integrasi Kanal & Replay Webhook, serta Drawer Simulator Siklus Operasional.
