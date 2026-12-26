import { z } from 'zod';

export const generatePairingSchema = z.object({
  channel_type: z.enum(['telegram_bot', 'whatsapp_bot', 'github', 'gitlab'], {
    message: 'Pilih jenis kanal yang ingin dihubungkan.',
  }),
  external_identifier: z.string().optional(),
});

export type GeneratePairingFormValues = z.infer<typeof generatePairingSchema>;
