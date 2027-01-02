import { isSmallType, typeTakesAWholeRow } from '../fieldTypes';
import type { SetupField } from './adminApi';

export type RowWidth = 'full' | 'half' | 'third';

export const columnsOfWidth: Record<RowWidth, number> = { full: 1, half: 2, third: 3 };

export const widthOfColumns: Record<number, RowWidth> = { 1: 'full', 2: 'half', 3: 'third' };

const typeInCode = (field: SetupField) => field.type.replace(/ /g, '_');

export const alwaysTakesAWholeRow = (field: SetupField): boolean => field.fixed || typeTakesAWholeRow(typeInCode(field));

export const widthOf = (field: SetupField): RowWidth => {
  if (alwaysTakesAWholeRow(field)) {
    return 'full';
  }
  if (field.width) {
    return field.width;
  }
  return isSmallType(typeInCode(field)) && !field.readOnly ? 'third' : 'full';
};

export interface FormRow {
  columns: number;
  fields: SetupField[];
}

export const rowsOf = (fields: SetupField[]): FormRow[] => {
  const rows: FormRow[] = [];
  fields.forEach((field) => {
    const columns = columnsOfWidth[widthOf(field)];
    const last = rows[rows.length - 1];
    if (last && last.columns === columns && last.fields.length < columns) {
      last.fields.push(field);
    } else {
      rows.push({ columns, fields: [field] });
    }
  });
  return rows;
};

export const withWidth = (fields: SetupField[], id: string, width: RowWidth): SetupField[] =>
  fields.map((field) => (field.id === id && !alwaysTakesAWholeRow(field) ? { ...field, width } : field));
