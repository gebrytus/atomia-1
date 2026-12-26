import type { ReactNode } from 'react';

export interface NavItemConfig {
  label: string;
  description: string;
  to: string;
  allowedRoles?: readonly string[];
  requiredPermission?: string;
}

export interface NavGroupConfig {
  groupLabel?: string;
  items: readonly NavItemConfig[];
}

export interface MetricSummaryItem {
  label: string;
  value: string | number;
  helper?: string;
}

export interface PageTemplateProps {
  title: string;
  subtitle: string;
  metaTitle?: string;
  actions?: ReactNode;
  metrics?: readonly MetricSummaryItem[];
  children: ReactNode;
}

export interface StatePanelProps {
  variant: 'loading' | 'empty' | 'error';
  title?: string;
  description?: string;
  actionLabel?: string;
  onAction?: () => void;
}

export interface FormSectionTemplateProps {
  title: string;
  description?: string;
  errorMessage?: string | null;
  onSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
  actions: ReactNode;
  children: ReactNode;
}
