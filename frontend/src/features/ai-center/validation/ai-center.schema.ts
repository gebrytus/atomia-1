import { z } from 'zod';

export const updateAiAgentSchema = z.object({
  primary_model: z.string().min(2, 'Pilih model utama untuk agen ini.'),
  fallback_model: z.string().optional(),
  temperature: z
    .number({ message: 'Isi angka temperatur antara 0 sampai 2.' })
    .min(0, 'Temperatur minimal 0.')
    .max(2, 'Temperatur maksimal 2.'),
  max_tokens: z
    .number({ message: 'Isi angka batas token respons.' })
    .int('Batas token harus bilangan bulat.')
    .min(128, 'Batas token minimal 128.')
    .max(16384, 'Batas token maksimal 16384.'),
});

export type UpdateAiAgentFormValues = z.infer<typeof updateAiAgentSchema>;

export const createAiPromptSchema = z.object({
  agent_key: z.enum(['planner', 'auditor', 'messenger', 'analyst', 'mediator', 'sp_drafter'], {
    message: 'Pilih salah satu dari 6 agen spesialis.',
  }),
  system_prompt: z.string().min(20, 'Tulis instruksi sistem minimal 20 karakter.'),
  user_prompt_template: z.string().min(5, 'Tulis template konteks minimal 5 karakter.'),
  activate: z.boolean(),
});

export type CreateAiPromptFormValues = z.infer<typeof createAiPromptSchema>;
