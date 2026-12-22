import { __ } from '@wordpress/i18n';
import type { ComponentType } from 'react';
import { findControl, useRegisteredControls, useRegisteredFieldTypes } from '../extensions';
import { ChoiceControl } from './ChoiceControl';
import type { ControlProps } from './controlTypes';
import { ReadOnly } from './fields.styles';
import { GroupControl } from './GroupControl';
import { LayoutsControl } from './LayoutsControl';
import { LinkControl } from './LinkControl';
import { FileControl, GalleryControl, ImageControl } from './MediaControls';
import { ReferenceControl } from './ReferenceControl';
import { RepeaterControl } from './RepeaterControl';
import { RichTextControl } from './RichTextControl';
import { ColorControl, DateControl, NumberControl, SwitchControl, TextControl } from './SimpleControls';
import { useEntryContext } from './EntryContext';

/**
 * The control of each built-in type. A function, so the controls are looked up when a form
 * renders: some of them render FieldControl themselves.
 */
const builtInControls = (): Record<string, ComponentType<ControlProps>> => ({
  number: NumberControl,
  range: NumberControl,
  true_false: SwitchControl,
  date_picker: DateControl,
  date_time_picker: DateControl,
  time_picker: DateControl,
  color_picker: ColorControl,
  select: ChoiceControl,
  radio: ChoiceControl,
  button_group: ChoiceControl,
  checkbox: ChoiceControl,
  terms: ReferenceControl,
  taxonomy: ReferenceControl,
  post_object: ReferenceControl,
  relationship: ReferenceControl,
  page_link: ReferenceControl,
  user: ReferenceControl,
  image: ImageControl,
  file: FileControl,
  gallery: GalleryControl,
  link: LinkControl,
  wysiwyg: RichTextControl,
  group: GroupControl,
  repeater: RepeaterControl,
  flexible_content: LayoutsControl,
  text: TextControl,
  textarea: TextControl,
  email: TextControl,
  url: TextControl,
  password: TextControl,
});

/** Built-in types whose look another field may ask for with `control`: those that take the same kind of value. */
const builtInLooks = new Set(['number', 'range', 'true_false', 'date_picker', 'date_time_picker', 'time_picker', 'color_picker', 'select', 'radio', 'button_group', 'checkbox', 'text', 'textarea', 'email', 'url', 'password', 'wysiwyg']);

/** The control for a type: one registered with registerFieldType() first, then the built-in one. */
const useTypeControl = (type: string | undefined, looksOnly = false): ComponentType<ControlProps> | undefined => {
  const registered = useRegisteredFieldTypes();
  if (!type) {
    return undefined;
  }
  return registered[type]?.control ?? (!looksOnly || builtInLooks.has(type) ? builtInControls()[type] : undefined);
};

/** Picks the control for a field: a registered one first, then the built-in one for its type. */
export const FieldControl = (props: ControlProps) => {
  const { field } = props;
  const registered = useRegisteredControls();
  const { collection, values } = useEntryContext();
  const lookControl = useTypeControl(field.control, true);
  if (!field.supported) {
    return <ReadOnly>{('notice' in field && field.notice) || __('This field can only be changed in WordPress.', 'collections-dashboard')}</ReadOnly>;
  }
  const custom = findControl(registered, field, collection);
  if (custom) {
    const Custom = custom.render;
    return <Custom {...props} Default={BuiltInControl} collection={collection} values={values} />;
  }
  // `control` may ask for the look of another type, such as buttons (button_group) for a select.
  if (field.control && lookControl && field.control !== field.type) {
    return <BuiltInControl {...props} field={{ ...field, type: field.control }} />;
  }
  return <BuiltInControl {...props} />;
};

export const BuiltInControl = (props: ControlProps) => {
  const Control = useTypeControl(props.field.type) ?? TextControl;
  return <Control {...props} />;
};
