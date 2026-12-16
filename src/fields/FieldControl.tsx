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

export const FieldControl = (props: ControlProps) => {
  const { field } = props;
  if (!field.supported) {
    return <ReadOnly>{('notice' in field && field.notice) || 'This field can only be changed in WordPress.'}</ReadOnly>;
  }
  switch (field.type) {
    case 'number':
    case 'range':
      return <NumberControl {...props} />;
    case 'true_false':
      return <SwitchControl {...props} />;
    case 'date_picker':
    case 'date_time_picker':
    case 'time_picker':
      return <DateControl {...props} />;
    case 'color_picker':
      return <ColorControl {...props} />;
    case 'select':
    case 'radio':
    case 'button_group':
    case 'checkbox':
      return <ChoiceControl {...props} />;
    case 'terms':
    case 'taxonomy':
    case 'post_object':
    case 'relationship':
    case 'page_link':
    case 'user':
      return <ReferenceControl {...props} />;
    case 'image':
      return <ImageControl {...props} />;
    case 'file':
      return <FileControl {...props} />;
    case 'gallery':
      return <GalleryControl {...props} />;
    case 'link':
      return <LinkControl {...props} />;
    case 'wysiwyg':
      return <RichTextControl {...props} />;
    case 'group':
      return <GroupControl {...props} />;
    case 'repeater':
      return <RepeaterControl {...props} />;
    case 'flexible_content':
      return <LayoutsControl {...props} />;
    default:
      return <TextControl {...props} />;
  }
};
