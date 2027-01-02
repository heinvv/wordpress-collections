const smallTypes = new Set(['number', 'range', 'select', 'date_picker', 'date_time_picker', 'time_picker', 'true_false', 'color_picker', 'email', 'text', 'password', 'url', 'post_object', 'user', 'taxonomy', 'terms', 'page_link']);

export const isSmallType = (type: string): boolean => smallTypes.has(type);

const typesThatTakeAWholeRow = new Set(['wysiwyg', 'group', 'repeater', 'flexible_content']);

export const typeTakesAWholeRow = (type: string): boolean => typesThatTakeAWholeRow.has(type);
