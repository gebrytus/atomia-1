import type { FormSectionTemplateProps } from '@/shared/types/layout.type';

export function FormSectionTemplate({
  title,
  description,
  errorMessage,
  onSubmit,
  actions,
  children,
}: FormSectionTemplateProps) {
  return (
    <section className="rounded-[10px] border border-border bg-surface p-6">
      <div className="border-b border-border pb-4">
        <h2 className="text-lg font-semibold text-ink">{title}</h2>
        {description && <p className="mt-1 text-sm text-ink-secondary">{description}</p>}
      </div>

      <form onSubmit={onSubmit} noValidate className="mt-5 space-y-4">
        {errorMessage && (
          <div
            role="alert"
            className="rounded-lg border border-danger/30 bg-danger-soft px-4 py-3 text-sm text-danger"
          >
            {errorMessage}
          </div>
        )}

        <div className="space-y-4">{children}</div>

        <div className="border-t border-border pt-4">{actions}</div>
      </form>
    </section>
  );
}
