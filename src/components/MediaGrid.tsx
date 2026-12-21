import FileIcon from '@mui/icons-material/InsertDriveFileOutlined';
import type { MediaFile } from '../types';
import { Grid, PickedMark, Tile, TileImage, TileName, TileReason } from './MediaGrid.styles';

interface MediaGridProps {
  files: MediaFile[];
  pickedIds?: number[];
  onChoose: (file: MediaFile) => void;
  /** Why a file cannot be chosen here, such as a field's size limits. Such files are shown but cannot be picked. */
  reasonNotToChoose?: (file: MediaFile) => string | null;
}

export const MediaGrid = ({ files, pickedIds, onChoose, reasonNotToChoose }: MediaGridProps) => (
  <Grid>
    {files.map((file) => {
      const position = pickedIds?.indexOf(file.id) ?? -1;
      const reason = reasonNotToChoose?.(file) ?? null;
      return (
        <li key={file.id}>
          <Tile type="button" disabled={reason !== null} onClick={() => onChoose(file)} {...(pickedIds ? { 'aria-pressed': position >= 0 } : {})}>
            <TileImage isPicked={position >= 0}>
              {file.thumbnail ? <img src={file.thumbnail} alt={file.alt} loading="lazy" /> : <FileIcon color="secondary" />}
              {position >= 0 && <PickedMark>{position + 1}</PickedMark>}
            </TileImage>
            <TileName>{file.fileName}</TileName>
            {reason && <TileReason>{reason}</TileReason>}
          </Tile>
        </li>
      );
    })}
  </Grid>
);
