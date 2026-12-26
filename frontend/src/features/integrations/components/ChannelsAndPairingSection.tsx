import { useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import {
  useGeneratePairingMutation,
  useTestChannelMutation,
  useUpdateChannelMutation,
} from '@/features/integrations/hooks/useIntegrations';
import type {
  IntegrationChannel,
  PairingCodeResult,
} from '@/features/integrations/types/integrations.type';
import {
  generatePairingSchema,
  type GeneratePairingFormValues,
} from '@/features/integrations/validation/integrations.schema';
import { FormField } from '@/shared/components/form/FormField';
import { SelectField } from '@/shared/components/form/SelectField';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';

interface ChannelsAndPairingSectionProps {
  channels: readonly IntegrationChannel[];
}

const CHANNEL_OPTIONS = [
  { value: 'telegram_bot', label: 'Telegram Bot (Kode 6 Digit)' },
  { value: 'whatsapp_bot', label: 'WhatsApp Bot (Kode 6 Digit)' },
  { value: 'github', label: 'Akun GitHub (Username)' },
  { value: 'gitlab', label: 'Akun GitLab (Username)' },
] as const;

export function ChannelsAndPairingSection({ channels }: ChannelsAndPairingSectionProps) {
  const [latestPairing, setLatestPairing] = useState<PairingCodeResult | null>(null);
  const updateChannelMutation = useUpdateChannelMutation();
  const testChannelMutation = useTestChannelMutation();
  const pairingMutation = useGeneratePairingMutation();

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<GeneratePairingFormValues>({
    resolver: zodResolver(generatePairingSchema),
    defaultValues: {
      channel_type: 'telegram_bot',
      external_identifier: '',
    },
  });

  async function onGeneratePairing(values: GeneratePairingFormValues) {
    const result = await pairingMutation.mutateAsync({
      channel_type: values.channel_type,
      external_identifier: values.external_identifier?.trim() || undefined,
    });
    setLatestPairing(result);
  }

  return (
    <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
      <section className="rounded-[10px] border border-border bg-surface p-6">
        <div className="border-b border-border pb-4">
          <h2 className="text-lg font-semibold text-ink">Konektor Bot & Repositori Git</h2>
          <p className="mt-0.5 text-sm text-ink-secondary">
            Aktifkan kanal pengiriman dan jalankan tes koneksi ke endpoint eksternal.
          </p>
        </div>

        <div className="mt-4 space-y-3">
          {channels.map((channel) => {
            const active = Boolean(channel.is_active);
            return (
              <div
                key={channel.id}
                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-canvas p-4"
              >
                <div>
                  <div className="flex items-center gap-2">
                    <p className="text-sm font-semibold text-ink">{channel.name}</p>
                    <span
                      className={
                        active
                          ? 'rounded bg-ok-soft px-2 py-0.5 text-[11px] font-semibold text-ok'
                          : 'rounded bg-warn-soft px-2 py-0.5 text-[11px] font-semibold text-warn'
                      }
                    >
                      {active ? 'Terhubung' : 'Nonaktif'}
                    </span>
                  </div>
                  <p className="mt-1 font-mono text-xs text-ink-secondary">
                    {channel.webhook_endpoint ?? '-'} · Env: {channel.secret_env_var ?? '-'}
                  </p>
                </div>

                <div className="flex flex-wrap gap-2">
                  <Button
                    variant={ButtonVariant.Secondary}
                    className="px-3 py-1.5 text-xs"
                    disabled={testChannelMutation.isPending}
                    onClick={() => testChannelMutation.mutate(channel.id)}
                  >
                    Uji Koneksi Kanal
                  </Button>
                  <Button
                    variant={active ? ButtonVariant.Secondary : ButtonVariant.Primary}
                    className="px-3 py-1.5 text-xs"
                    disabled={updateChannelMutation.isPending}
                    onClick={() =>
                      updateChannelMutation.mutate({
                        channelId: channel.id,
                        payload: { is_active: !active },
                      })
                    }
                  >
                    {active ? 'Nonaktifkan Kanal' : 'Aktifkan Kanal'}
                  </Button>
                </div>
              </div>
            );
          })}
        </div>
      </section>

      <section className="rounded-[10px] border border-border bg-surface p-6">
        <div className="border-b border-border pb-4">
          <h2 className="text-lg font-semibold text-ink">Pairing Bot dan GitHub</h2>
          <p className="mt-0.5 text-sm text-ink-secondary">
            Buat kode 6 digit untuk dikirim via /start di Bot Telegram atau hubungkan username Git.
          </p>
        </div>

        <form
          onSubmit={handleSubmit((vals) => void onGeneratePairing(vals))}
          className="mt-4 space-y-4"
        >
          <SelectField
            label="Pilih Kanal"
            options={CHANNEL_OPTIONS}
            error={errors.channel_type?.message}
            {...register('channel_type')}
          />
          <FormField
            label="Username Git / Nomor WA (Opsional)"
            placeholder="Contoh: genthaandikaa"
            error={errors.external_identifier?.message}
            {...register('external_identifier')}
          />
          <Button type="submit" disabled={pairingMutation.isPending} className="w-full">
            {pairingMutation.isPending ? 'Membuat Kode...' : 'Buat Kode Pairing'}
          </Button>
        </form>

        {latestPairing && (
          <div className="mt-4 rounded-lg border border-brand/30 bg-brand-soft p-4">
            <p className="text-xs font-medium text-ink-secondary">Kode Pairing 6 Digit Aktif</p>
            <p className="mt-1 font-mono text-2xl font-bold tracking-widest text-brand tabular-nums">
              {latestPairing.pairing_code}
            </p>
            <p className="mt-1 text-xs text-ink-secondary">
              Kirim <span className="font-mono">/start {latestPairing.pairing_code}</span> ke Bot
              Telegram perusahaan.
            </p>
          </div>
        )}
      </section>
    </div>
  );
}
