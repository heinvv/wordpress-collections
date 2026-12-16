import FileIcon from '@mui/icons-material/InsertDriveFileOutlined';
import type { MediaFile } from '../types';
import { Grid, PickedMark, Tile, TileImage, TileName } from './MediaGrid.styles';

interface MediaGridProps {
  files: MediaFile[];
  pickedIds?: number[];
  onChoose: (file: MediaFile) => void;
}

export const MediaGrid = ({ files, pickedIds, onChoose }: MediaGridProps) => (
  <Grid>
    {files.map((file) => {
      const position = pickedIds?.indexOf(file.id) ?? -1;
      return (
        <li key={file.id}>
          <Tile type="button" onClick={() => onChoose(file)} {...(pickedIds ? { 'aria-pressed': position >= 0 } : {})}>
            <TileImage isPicked={position >= 0}>
              {file.thumbnail ? <img src={file.thumbnail} alt={file.alt} loading="lazy" /> : <FileIcon color="secondary" />}
              {position >= 0 && <PickedMark>{position + 1}</PickedMark>}
            </TileImage>
            <TileName>{file.fileName}</TileName>
          </Tile>
        </li>
      );
    })}
  </Grid>
);
