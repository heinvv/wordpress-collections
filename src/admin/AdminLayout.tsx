import Typography from '@mui/material/Typography';
import type { ReactNode } from 'react';
import { Eyebrow, Header, Screen, Section, SectionText, SectionTop } from './AdminLayout.styles';

/** A settings screen in wp-admin: a title and its sections. */
export const AdminScreen = ({ title, intro, before, children }: { title: string; intro?: ReactNode; before?: ReactNode; children: ReactNode }) => (
  <Screen>
    <Header>
      {before}
      <Eyebrow>Collections</Eyebrow>
      <Typography variant="h1">{title}</Typography>
      {intro && (
        <Typography color="textSecondary" component="div">
          {intro}
        </Typography>
      )}
    </Header>
    {children}
  </Screen>
);

/** A panel with a heading, a line about it, something beside the heading, and its content. */
export const AdminSection = ({ title, text, aside, children, labelId }: { title: string; text?: ReactNode; aside?: ReactNode; children?: ReactNode; labelId?: string }) => (
  <Section aria-labelledby={labelId}>
    <SectionTop>
      <SectionText>
        <Typography variant="h2" id={labelId}>
          {title}
        </Typography>
        {text && (
          <Typography variant="body2" color="textSecondary" component="div">
            {text}
          </Typography>
        )}
      </SectionText>
      {aside}
    </SectionTop>
    {children}
  </Section>
);
