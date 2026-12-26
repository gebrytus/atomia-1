import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { Spinner } from '@/shared/components/ui/Spinner';
import type { StatePanelProps } from '@/shared/types/layout.type';

export function StatePanel({
  variant,
  title,
  description,
  actionLabel,
  onAction,
}: StatePanelProps) {
  if (variant === 'loading') {
    return (
      <div
        role="status"
        className="flex flex-col items-center justify-center rounded-[10px] border border-border bg-surface px-6 py-12 text-center"
      >
        <Spinner label={title ?? 'Memuat data...'} />
        {description && <p className="mt-2 text-xs text-ink-secondary">{description}</p>}
      </div>
    );
  }

  const isError = variant === 'error';
  const resolvedTitle =
    title ?? (isError ? 'Data belum bisa ditampilkan' : 'Belum ada data tercatat');
  const resolvedDescription =
    description ??
    (isError
      ? 'Muat ulang untuk mencoba lagi.'
      : 'Data yang sudah dibuat akan tampil di bagian ini.');
  const resolvedActionLabel = actionLabel ?? (isError ? 'Muat Ulang Data' : undefined);

  return (
    <div
      role={isError ? 'alert' : undefined}
      className="rounded-[10px] border border-border bg-surface px-6 py-10 text-center"
    >
      <h2 className="text-base font-semibold text-ink">{resolvedTitle}</h2>
      <p className="mx-auto mt-1.5 max-w-md text-sm text-ink-secondary">{resolvedDescription}</p>
      {resolvedActionLabel && onAction && (
        <div className="mt-5">
          <Button
            variant={isError ? ButtonVariant.Secondary : ButtonVariant.Primary}
            onClick={onAction}
          >
            {resolvedActionLabel}
          </Button>
        </div>
      )}
    </div>
  );
}
