import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import type { SearchPreviewData } from '../types';
import { Address, Counts, Result, ResultText, ResultTitle, TooLong } from './SearchPreview.styles';
import { DESCRIPTION_LENGTH, TITLE_LENGTH, searchResult } from './searchResult';

interface Props {
  data: SearchPreviewData;
  title: string;
  description: string;
  entryTitle: string;
  excerpt: string;
}

const Count = ({ label, length, limit }: { label: string; length: number; limit: number }) => {
  /* translators: 1: what is counted, such as Title, 2: number of characters, 3: about how many fit */
  const text = sprintf(__('%1$s: %2$d of about %3$d characters', 'collections-dashboard'), label, length, limit);
  return <span>{length > limit ? <TooLong>{text}</TooLong> : text}</span>;
};

/** A search result as Google shows it, made from the SEO fields while someone types, or from the SEO plugin's templates. */
export const SearchPreview = ({ data, ...values }: Props) => {
  const result = searchResult(data, values);
  return (
    <section aria-labelledby="wpc-search-preview">
      <Typography id="wpc-search-preview" variant="h3" component="h2" gutterBottom>
        {__('In search results', 'collections-dashboard')}
      </Typography>
      <Result>
        <Address>{result.url}</Address>
        <ResultTitle>{result.title}</ResultTitle>
        <ResultText>{result.description || __('Without a meta description, search engines show a piece of the page.', 'collections-dashboard')}</ResultText>
      </Result>
      <Counts>
        <Count label={__('Title', 'collections-dashboard')} length={result.title.length} limit={TITLE_LENGTH} />
        <Count label={__('Description', 'collections-dashboard')} length={result.description.length} limit={DESCRIPTION_LENGTH} />
      </Counts>
    </section>
  );
};
