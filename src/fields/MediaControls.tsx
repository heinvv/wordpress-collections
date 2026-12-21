import AddIcon from '@mui/icons-material/AddOutlined';
import ArrowLeftIcon from '@mui/icons-material/KeyboardArrowLeftOutlined';
import ArrowRightIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import CloseIcon from '@mui/icons-material/CloseOutlined';
import SwapIcon from '@mui/icons-material/SwapHorizOutlined';
import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Typography from '@mui/material/Typography';
import { useState } from 'react';
import { MediaPicker } from '../components/MediaPicker';
import type { MediaFile } from '../types';
import type { ControlProps } from './controlTypes';
import { useFieldContext } from './FieldContext';
import { AddPhoto, FileRow, Photo, PhotoGrid, PhotoTools, SingleImage } from './fields.styles';

const PhotoImage = ({ file }: { file: MediaFile | null | undefined }) => (file ? <img src={file.thumbnail ?? file.url} alt={file.alt || file.title} /> : null);

const useMediaPicking = () => {
  const { references, addReference } = useFieldContext();
  const [isOpen, setIsOpen] = useState(false);
  return {
    files: references.media,
    isOpen,
    open: () => setIsOpen(true),
    close: () => setIsOpen(false),
    remember: (files: MediaFile[]) => files.forEach((file) => addReference('media', file.id, file)),
  };
};

export const ImageControl = ({ field, value, onChange }: ControlProps) => {
  const picking = useMediaPicking();
  const id = value as number | null;
  return (
    <>
      <SingleImage>
        {id ? (
          <Photo>
            <PhotoImage file={picking.files[id]} />
            <PhotoTools>
              <IconButton size="small" aria-label="Choose another image" onClick={picking.open}>
                <SwapIcon fontSize="small" />
              </IconButton>
              <IconButton size="small" aria-label="Remove image" onClick={() => onChange(null)}>
                <CloseIcon fontSize="small" />
              </IconButton>
            </PhotoTools>
          </Photo>
        ) : (
          <AddPhoto type="button" onClick={picking.open}>
            <AddIcon fontSize="small" />
            Add image
          </AddPhoto>
        )}
      </SingleImage>
      <MediaPicker
        isOpen={picking.isOpen}
        limits={field.limits}
        mimeTypes={field.mimeTypes}
        kind="image"
        onClose={picking.close}
        onPick={(files) => {
          picking.remember(files);
          onChange(files[0]?.id ?? null);
        }}
      />
    </>
  );
};

export const GalleryControl = ({ field, value, onChange }: ControlProps) => {
  const picking = useMediaPicking();
  const ids = (value as number[] | null) ?? [];
  const maximum = Number(field.max) || Infinity;
  const isFull = ids.length >= maximum;
  const apply = (next: number[]) => onChange(next.length > 0 ? next : null);
  const move = (index: number, distance: -1 | 1) => {
    const next = [...ids];
    [next[index], next[index + distance]] = [next[index + distance], next[index]];
    apply(next);
  };
  return (
    <>
      <PhotoGrid>
        {ids.map((id, index) => (
          <Photo key={id}>
            <PhotoImage file={picking.files[id]} />
            <PhotoTools>
              <IconButton size="small" aria-label={`Move photo ${index + 1} forward`} disabled={index === 0} onClick={() => move(index, -1)}>
                <ArrowLeftIcon fontSize="small" />
              </IconButton>
              <IconButton size="small" aria-label={`Move photo ${index + 1} back`} disabled={index === ids.length - 1} onClick={() => move(index, 1)}>
                <ArrowRightIcon fontSize="small" />
              </IconButton>
              <IconButton size="small" aria-label={`Remove photo ${index + 1}`} onClick={() => apply(ids.filter((item) => item !== id))}>
                <CloseIcon fontSize="small" />
              </IconButton>
            </PhotoTools>
          </Photo>
        ))}
        {!isFull && (
          <AddPhoto type="button" onClick={picking.open}>
            <AddIcon fontSize="small" />
            Add photos
          </AddPhoto>
        )}
      </PhotoGrid>
      {maximum !== Infinity && (
        <Typography variant="caption" color="textSecondary">
          {ids.length} of at most {maximum}
        </Typography>
      )}
      <MediaPicker
        isOpen={picking.isOpen}
        limits={field.limits}
        mimeTypes={field.mimeTypes}
        kind="image"
        isMultiple
        onClose={picking.close}
        onPick={(files) => {
          picking.remember(files);
          apply([...ids, ...files.map((file) => file.id).filter((id) => !ids.includes(id))].slice(0, maximum));
        }}
      />
    </>
  );
};

export const FileControl = ({ field, value, onChange }: ControlProps) => {
  const picking = useMediaPicking();
  const id = value as number | null;
  const file = id ? picking.files[id] : null;
  return (
    <>
      {id ? (
        <FileRow>
          <a href={file?.url} target="_blank" rel="noreferrer">
            {file?.fileName ?? `#${id}`}
          </a>
          <IconButton size="small" aria-label="Choose another file" onClick={picking.open}>
            <SwapIcon fontSize="small" />
          </IconButton>
          <IconButton size="small" aria-label="Remove file" onClick={() => onChange(null)}>
            <CloseIcon fontSize="small" />
          </IconButton>
        </FileRow>
      ) : (
        <div>
          <Button startIcon={<AddIcon />} onClick={picking.open}>
            Choose file
          </Button>
        </div>
      )}
      <MediaPicker
        isOpen={picking.isOpen}
        limits={field.limits}
        mimeTypes={field.mimeTypes}
        kind="all"
        onClose={picking.close}
        onPick={(files) => {
          picking.remember(files);
          onChange(files[0]?.id ?? null);
        }}
      />
    </>
  );
};
