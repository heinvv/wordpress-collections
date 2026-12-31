import { cleanThemeSettings, type ThemeSettings } from '../design/themes';

export const templateFormat = 'collections-dashboard-template';

export interface Template {
  name: string;
  theme: ThemeSettings;
  css: string;
}

export const templateFile = ({ name, theme, css }: Template) => JSON.stringify({ format: templateFormat, version: 1, name, theme, css }, null, 2);

export const readTemplateFile = (text: string): Template | null => {
  let data: unknown;
  try {
    data = JSON.parse(text);
  } catch {
    return null;
  }
  const file = (data ?? {}) as { format?: unknown; name?: unknown; theme?: unknown; css?: unknown };
  if (file.format !== templateFormat || typeof file.theme !== 'object' || file.theme === null) {
    return null;
  }
  return {
    name: typeof file.name === 'string' ? file.name : '',
    theme: cleanThemeSettings(file.theme),
    css: typeof file.css === 'string' ? file.css : '',
  };
};

export const templateFileName = (name: string) => `${name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'template'}.json`;

export const downloadTemplate = (template: Template) => {
  const link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([templateFile(template)], { type: 'application/json' }));
  link.download = templateFileName(template.name);
  link.click();
  URL.revokeObjectURL(link.href);
};
