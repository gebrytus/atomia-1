import { BRAND } from '@/shared/config/brand.config';
import type { PageTemplateProps } from '@/shared/types/layout.type';

export function PageTemplate({
  title,
  subtitle,
  metaTitle,
  actions,
  metrics,
  children,
}: PageTemplateProps) {
  return (
    <div className="space-y-6">
      <title>{`${metaTitle ?? title} — ${BRAND.name}`}</title>
      <meta name="description" content={subtitle} />

      <section className="rounded-[10px] border border-border bg-surface p-6">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{title}</h1>
            <p className="mt-1.5 max-w-2xl text-sm text-ink-secondary">{subtitle}</p>
          </div>
          {actions && <div className="flex flex-wrap items-center gap-2.5">{actions}</div>}
        </div>

        {metrics && metrics.length > 0 && (
          <dl className="mt-5 grid gap-3 border-t border-border pt-5 sm:grid-cols-2 lg:grid-cols-4">
            {metrics.map((metric) => (
              <div
                key={metric.label}
                className="rounded-lg border border-border bg-canvas px-4 py-3"
              >
                <dt className="text-xs font-medium text-ink-secondary">{metric.label}</dt>
                <dd className="mt-1 font-mono text-xl font-semibold text-ink tabular-nums">
                  {metric.value}
                </dd>
                {metric.helper && (
                  <p className="mt-0.5 text-xs text-ink-muted">{metric.helper}</p>
                )}
              </div>
            ))}
          </dl>
        )}
      </section>

      <div className="space-y-6">{children}</div>
    </div>
  );
}
