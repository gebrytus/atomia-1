import { env } from '@/shared/config/env';

export const BRAND = {
  name: env.appName,
  companyName: 'PT Atomia Nusantara Teknologi',
  tagline: 'Ruang Kerja Operasional Tim',
  dispatchTime: '04:00 WIB',
  pullAheadCutoff: '15:00 WIB',
  reportDeadline: '17:00 WIB',
  disputeWindow: '48 Jam',
} as const;
