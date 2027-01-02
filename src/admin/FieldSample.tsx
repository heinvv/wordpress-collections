import FileIcon from '@mui/icons-material/AttachFileOutlined';
import CalendarIcon from '@mui/icons-material/CalendarTodayOutlined';
import StarIcon from '@mui/icons-material/StarBorder';
import ImageIcon from '@mui/icons-material/ImageOutlined';
import ChoiceIcon from '@mui/icons-material/KeyboardArrowDown';
import LinkIcon from '@mui/icons-material/LinkOutlined';
import PlaceIcon from '@mui/icons-material/PlaceOutlined';
import PlayIcon from '@mui/icons-material/PlayCircleOutlined';
import TimeIcon from '@mui/icons-material/ScheduleOutlined';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { Editor, EditorTools, Line, Lines, Option, Options, Picture, SampleBox, SampleValue, Segments, Slider, Swatch, Switch, SwitchKnob, SwitchTrack, Tick } from './FieldSample.styles';

interface SampleProps {
  compact: boolean;
}

const Input = ({ value, icon, before, compact }: SampleProps & { value: string; icon?: ReactNode; before?: ReactNode }) => (
  <SampleBox compact={compact}>
    {before}
    <SampleValue>{value}</SampleValue>
    {icon}
  </SampleBox>
);

const TextLines = ({ compact, count }: SampleProps & { count: number }) => (
  <Lines compact={compact}>
    {Array.from({ length: count }, (_, index) => (
      <Line key={index} style={{ width: `${[92, 78, 96, 60][index % 4]}%` }} />
    ))}
  </Lines>
);

const TextEditor = ({ compact }: SampleProps) => (
  <Editor compact={compact}>
    <EditorTools>
      <span>B</span>
      <span>I</span>
      <span>U</span>
      <span>H2</span>
      <span>{__('• List', 'collections-dashboard')}</span>
      {!compact && <span>{__('1. List', 'collections-dashboard')}</span>}
      <span>{__('Link', 'collections-dashboard')}</span>
    </EditorTools>
    <TextLines compact={compact} count={compact ? 2 : 4} />
  </Editor>
);

const Choices = ({ round }: { round: boolean }) => (
  <Options>
    {[__('Option one', 'collections-dashboard'), __('Option two', 'collections-dashboard')].map((option) => (
      <Option key={option}>
        <Tick round={round} />
        {option}
      </Option>
    ))}
  </Options>
);

const OnOff = () => (
  <Switch>
    <SwitchTrack>
      <SwitchKnob />
    </SwitchTrack>
    {__('No', 'collections-dashboard')}
  </Switch>
);

const choiceTypes = new Set(['select', 'post object', 'page link', 'relationship', 'taxonomy', 'terms', 'user']);

const sampleOf = (type: string, compact: boolean): ReactNode => {
  if (/wysiwyg|editor|content/.test(type)) {
    return <TextEditor compact={compact} />;
  }
  if (/textarea|structured/.test(type)) {
    return <TextLines compact={compact} count={compact ? 2 : 3} />;
  }
  if (/gallery|image|thumbnail/.test(type)) {
    return (
      <Picture compact={compact}>
        <ImageIcon />
        {/gallery/.test(type) ? __('Choose images', 'collections-dashboard') : __('Choose an image', 'collections-dashboard')}
      </Picture>
    );
  }
  if (/file|media/.test(type)) {
    return <Input compact={compact} value={__('Choose a file', 'collections-dashboard')} icon={<FileIcon />} />;
  }
  if (/google map|map/.test(type)) {
    return (
      <Picture compact={compact}>
        <PlaceIcon />
        {__('Map', 'collections-dashboard')}
      </Picture>
    );
  }
  if (/true false|toggle|boolean/.test(type)) {
    return <OnOff />;
  }
  if (type === 'checkbox') {
    return <Choices round={false} />;
  }
  if (type === 'radio') {
    return <Choices round />;
  }
  if (type === 'button group') {
    return (
      <Segments>
        <span>{__('Option one', 'collections-dashboard')}</span>
        <span>{__('Option two', 'collections-dashboard')}</span>
      </Segments>
    );
  }
  if (choiceTypes.has(type)) {
    return <Input compact={compact} value={__('Choose…', 'collections-dashboard')} icon={<ChoiceIcon />} />;
  }
  if (type === 'date time picker') {
    return <Input compact={compact} value={__('12 May, 14:30', 'collections-dashboard')} icon={<CalendarIcon />} />;
  }
  if (type === 'date picker') {
    return <Input compact={compact} value={__('12 May', 'collections-dashboard')} icon={<CalendarIcon />} />;
  }
  if (type === 'time picker') {
    return <Input compact={compact} value="14:30" icon={<TimeIcon />} />;
  }
  if (type === 'color picker') {
    return <Input compact={compact} value="#2563eb" before={<Swatch />} />;
  }
  if (type === 'icon picker') {
    return <Input compact={compact} value={__('Choose an icon', 'collections-dashboard')} before={<StarIcon fontSize="small" />} />;
  }
  if (type === 'range') {
    return <Slider />;
  }
  if (type === 'link') {
    return <Input compact={compact} value={__('Link text', 'collections-dashboard')} icon={<LinkIcon />} />;
  }
  if (type === 'oembed') {
    return <Input compact={compact} value="https://youtube.com/…" icon={<PlayIcon />} />;
  }
  if (type === 'email') {
    return <Input compact={compact} value="name@example.com" />;
  }
  if (type === 'url') {
    return <Input compact={compact} value="https://" />;
  }
  if (type === 'password') {
    return <Input compact={compact} value="••••••••" />;
  }
  if (type === 'number') {
    return <Input compact={compact} value="12" />;
  }
  return <Input compact={compact} value={__('Some text', 'collections-dashboard')} />;
};

export const FieldSample = ({ type, compact = false }: { type: string; compact?: boolean }) => <div aria-hidden>{sampleOf(type, compact)}</div>;
