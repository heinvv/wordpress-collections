import FlipIcon from '@mui/icons-material/Flip';
import RotateLeftIcon from '@mui/icons-material/RotateLeft';
import RotateRightIcon from '@mui/icons-material/RotateRight';
import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import IconButton from '@mui/material/IconButton';
import TextField from '@mui/material/TextField';
import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState, type KeyboardEvent, type PointerEvent } from 'react';
import { useMessages } from '../components/Messages';
import { Grow } from '../components/Page.styles';
import { useEditImage } from '../queries';
import type { MediaFile } from '../types';
import { cropAfterDrag, fullCrop, isFull, resultSize, type Crop, type Handle } from './imageEdit';
import { Corner, EditStage, Frame, Tools } from './ImageEditor.styles';

const aspects: Record<string, number | null> = { free: null, '1:1': 1, '4:3': 4 / 3, '3:2': 3 / 2, '16:9': 16 / 9 };

const corners: Handle[] = ['nw', 'ne', 'sw', 'se'];

interface ImageEditorProps {
  file: MediaFile;
  onClose: () => void;
  onSaved: () => void;
}

/** Turn, mirror, crop and scale an image. The image is drawn as it will be; the frame is the part to keep. */
export const ImageEditor = ({ file, onClose, onSaved }: ImageEditorProps) => {
  const [rotate, setRotate] = useState(0);
  const [flipH, setFlipH] = useState(false);
  const [flipV, setFlipV] = useState(false);
  const [crop, setCrop] = useState<Crop>(fullCrop);
  const [aspect, setAspect] = useState('free');
  const [width, setWidth] = useState('');
  const [image, setImage] = useState<HTMLImageElement | null>(null);
  const canvas = useRef<HTMLCanvasElement>(null);
  const drag = useRef<{ handle: Handle; x: number; y: number; crop: Crop } | null>(null);
  const edit = useEditImage();
  const { tell, tellProblem } = useMessages();
  const turned = rotate % 180 !== 0;
  // The size of the whole image after turning, in pixels of the original.
  const turnedSize = { width: turned ? file.height : file.width, height: turned ? file.width : file.height };
  const ratio = aspects[aspect] ?? null;
  const result = resultSize(turnedSize, crop, Number(width) || 0);

  useEffect(() => {
    const loading = new Image();
    loading.onload = () => setImage(loading);
    loading.src = file.large ?? file.url;
  }, [file]);

  useEffect(() => {
    const element = canvas.current;
    if (!element || !image) {
      return;
    }
    const scale = Math.min(560 / (turned ? image.naturalHeight : image.naturalWidth), 380 / (turned ? image.naturalWidth : image.naturalHeight), 1);
    const drawWidth = image.naturalWidth * scale;
    const drawHeight = image.naturalHeight * scale;
    element.width = Math.round(turned ? drawHeight : drawWidth);
    element.height = Math.round(turned ? drawWidth : drawHeight);
    const context = element.getContext('2d');
    if (!context) {
      return;
    }
    // As on the server: turn first, then mirror the turned image.
    context.setTransform(1, 0, 0, 1, 0, 0);
    context.clearRect(0, 0, element.width, element.height);
    context.translate(element.width / 2, element.height / 2);
    context.scale(flipH ? -1 : 1, flipV ? -1 : 1);
    context.rotate((rotate * Math.PI) / 180);
    context.drawImage(image, -drawWidth / 2, -drawHeight / 2, drawWidth, drawHeight);
  }, [image, rotate, flipH, flipV, turned]);

  /** Turning or mirroring starts the frame again: the part to keep is chosen on the image as it ends up. */
  const transform = (change: () => void) => {
    change();
    setCrop(fullCrop);
  };
  const chooseAspect = (next: string) => {
    setAspect(next);
    const nextRatio = aspects[next] ?? null;
    if (nextRatio) {
      setCrop(cropAfterDrag({ handle: 'se', crop: fullCrop, dx: 0, dy: 0, ratio: nextRatio, size: turnedSize, fit: true }));
    }
  };
  const startDrag = (handle: Handle) => (event: PointerEvent) => {
    event.preventDefault();
    event.stopPropagation();
    (event.target as HTMLElement).setPointerCapture(event.pointerId);
    drag.current = { handle, x: event.clientX, y: event.clientY, crop };
  };
  const moveDrag = (event: PointerEvent) => {
    const start = drag.current;
    const element = canvas.current;
    if (!start || !element) {
      return;
    }
    const box = element.getBoundingClientRect();
    setCrop(cropAfterDrag({ handle: start.handle, crop: start.crop, dx: (event.clientX - start.x) / box.width, dy: (event.clientY - start.y) / box.height, ratio, size: turnedSize }));
  };
  const nudge = (event: KeyboardEvent) => {
    const steps: Record<string, [number, number]> = { ArrowLeft: [-0.01, 0], ArrowRight: [0.01, 0], ArrowUp: [0, -0.01], ArrowDown: [0, 0.01] };
    const step = steps[event.key];
    if (!step) {
      return;
    }
    event.preventDefault();
    setCrop(cropAfterDrag({ handle: event.shiftKey ? 'se' : 'move', crop, dx: step[0], dy: step[1], ratio, size: turnedSize }));
  };

  const save = () =>
    edit.mutate(
      { id: file.id, rotate, flipH, flipV, crop: isFull(crop) ? undefined : crop, width: Number(width) || undefined },
      {
        onSuccess: () => {
          tell(__('Image saved. The original is kept and can be brought back.', 'collections-dashboard'));
          onSaved();
        },
        onError: tellProblem,
      },
    );

  return (
    <Dialog open onClose={onClose} maxWidth="md" fullWidth>
      <DialogTitle>{sprintf(/* translators: %s: file name */ __('Edit %s', 'collections-dashboard'), file.fileName)}</DialogTitle>
      <DialogContent>
        <Tools>
          <Tooltip title={__('Turn left', 'collections-dashboard')}>
            <IconButton aria-label={__('Turn left', 'collections-dashboard')} onClick={() => transform(() => setRotate((rotate + 270) % 360))}>
              <RotateLeftIcon />
            </IconButton>
          </Tooltip>
          <Tooltip title={__('Turn right', 'collections-dashboard')}>
            <IconButton aria-label={__('Turn right', 'collections-dashboard')} onClick={() => transform(() => setRotate((rotate + 90) % 360))}>
              <RotateRightIcon />
            </IconButton>
          </Tooltip>
          <Tooltip title={__('Mirror left to right', 'collections-dashboard')}>
            <IconButton aria-label={__('Mirror left to right', 'collections-dashboard')} aria-pressed={flipH} onClick={() => transform(() => setFlipH(!flipH))}>
              <FlipIcon />
            </IconButton>
          </Tooltip>
          <Tooltip title={__('Upside down', 'collections-dashboard')}>
            <IconButton aria-label={__('Upside down', 'collections-dashboard')} aria-pressed={flipV} onClick={() => transform(() => setFlipV(!flipV))}>
              <FlipIcon sx={{ transform: 'rotate(90deg)' }} />
            </IconButton>
          </Tooltip>
          <ToggleButtonGroup size="small" exclusive value={aspect} onChange={(_event, next: string | null) => next && chooseAspect(next)} aria-label={__('Shape of the part to keep', 'collections-dashboard')}>
            {Object.keys(aspects).map((name) => (
              <ToggleButton key={name} value={name}>
                {name === 'free' ? __('Free', 'collections-dashboard') : name}
              </ToggleButton>
            ))}
          </ToggleButtonGroup>
        </Tools>
        <EditStage onPointerMove={moveDrag} onPointerUp={() => (drag.current = null)}>
          <canvas ref={canvas} aria-label={__('The image as it will be', 'collections-dashboard')} />
          {image && (
            <Frame
              tabIndex={0}
              role="group"
              aria-label={__('Part to keep. The arrow keys move it; with Shift they change its size.', 'collections-dashboard')}
              style={{ left: `${crop.x * 100}%`, top: `${crop.y * 100}%`, width: `${crop.width * 100}%`, height: `${crop.height * 100}%` }}
              onPointerDown={startDrag('move')}
              onKeyDown={nudge}
            >
              {corners.map((corner) => (
                <Corner key={corner} corner={corner} onPointerDown={startDrag(corner)} aria-hidden />
              ))}
            </Frame>
          )}
        </EditStage>
        <Tools>
          <TextField
            type="number"
            label={__('Width in pixels', 'collections-dashboard')}
            value={width}
            placeholder={String(Math.round(turnedSize.width * crop.width))}
            onChange={(event) => setWidth(event.target.value)}
            slotProps={{ htmlInput: { min: 1, max: Math.round(turnedSize.width * crop.width) }, inputLabel: { shrink: true } }}
            helperText={__('Only smaller. Leave empty to keep the size.', 'collections-dashboard')}
            sx={{ width: 220 }}
          />
          <Typography variant="body2" color="textSecondary">
            {sprintf(/* translators: 1: width in pixels, 2: height in pixels */ __('The image will be %1$d × %2$d pixels.', 'collections-dashboard'), result.width, result.height)}
          </Typography>
        </Tools>
      </DialogContent>
      <DialogActions>
        <Button
          variant="text"
          onClick={() => {
            setRotate(0);
            setFlipH(false);
            setFlipV(false);
            setCrop(fullCrop);
            setAspect('free');
            setWidth('');
          }}
        >
          {__('Start again', 'collections-dashboard')}
        </Button>
        <Grow />
        <Button onClick={onClose}>{__('Cancel', 'collections-dashboard')}</Button>
        <Button variant="contained" loading={edit.isPending} onClick={save}>
          {__('Save image', 'collections-dashboard')}
        </Button>
      </DialogActions>
    </Dialog>
  );
};
