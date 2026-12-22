import { cleanThemeSettings, type ThemeSettings } from '../design/themes';

/** What a template file says it is, as Appearance::TEMPLATE_FORMAT in PHP. */
export const templateFormat = 'collections-dashboard-template';

export interface Template {
  name: string;
  theme: ThemeSettings;
  css: string;
}

/** A template as a file to keep or to bring to another site. */
export const templateFile = ({ name, theme, css }: Template) => JSON.stringify({ format: templateFormat, version: 1, name, theme, css }, null, 2);

/** The template in a file, cleaned like a saved theme; null when the file is not a template. */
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

/** A file name for the template: letters, digits and dashes. */
export const templateFileName = (name: string) => `${name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'template'}.json`;

/** Lets the browser save the template as a file. */
export const downloadTemplate = (template: Template) => {
  const link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([templateFile(template)], { type: 'application/json' }));
  link.download = templateFileName(template.name);
  link.click();
  URL.revokeObjectURL(link.href);
};
