/** What the brand pages show. The files themselves are made by `npm run brand`. */
import type { DownloadFile } from './components/FileList';
import type { Logo } from './components/LogoCard';
import type { Colour } from './components/Swatches';

const file = ( name: string ) => `/brand/collections-${ name }`;

export const kit = file( 'brand-kit.zip' );
export const mark = file( 'mark.svg' );

export const logos: Logo[] = [
	{ name: 'Glazed mark', text: 'The C in five glazes of vermilion.', file: file( 'mark' ), on: 'grey', width: 88, height: 88 },
	{ name: 'Logo, dark lettering', text: 'For light backgrounds.', file: file( 'logo-dark-lettering' ), on: 'grey', width: 220, height: 48 },
	{ name: 'Logo, light lettering', text: 'For dark backgrounds.', file: file( 'logo-light-lettering' ), on: 'dark', width: 220, height: 48 },
	{ name: 'Logo, on vermilion', text: 'For vermilion blocks and covers.', file: file( 'logo-on-vermilion' ), on: 'vermilion', width: 220, height: 48 },
	{ name: 'Wordmark, dark', text: 'Outlined Outfit 600, no font needed.', file: file( 'wordmark-dark' ), on: 'grey', width: 170, height: 36 },
	{ name: 'Wordmark, light', text: 'Outlined Outfit 600, no font needed.', file: file( 'wordmark-light' ), on: 'dark', width: 170, height: 36 },
	{ name: 'Dashboard logo, dark lettering', text: 'The full product name, for light backgrounds.', file: file( 'dashboard-logo-dark-lettering' ), on: 'grey', width: 264, height: 32 },
	{ name: 'Dashboard logo, light lettering', text: 'The full product name, for dark backgrounds.', file: file( 'dashboard-logo-light-lettering' ), on: 'dark', width: 264, height: 32 },
	{ name: 'Dashboard logo, on vermilion', text: 'The full product name, for vermilion blocks.', file: file( 'dashboard-logo-on-vermilion' ), on: 'vermilion', width: 264, height: 32 },
	{ name: 'Dashboard logo, stacked dark', text: 'On two lines, for square spaces.', file: file( 'dashboard-logo-stacked-dark-lettering' ), on: 'grey', width: 176, height: 60 },
	{ name: 'Dashboard logo, stacked light', text: 'On two lines, for dark square spaces.', file: file( 'dashboard-logo-stacked-light-lettering' ), on: 'dark', width: 176, height: 60 },
	{ name: 'Dashboard logo, stacked on vermilion', text: 'On two lines, for vermilion blocks.', file: file( 'dashboard-logo-stacked-on-vermilion' ), on: 'vermilion', width: 176, height: 60 },
	{ name: 'Dashboard logo, ink', text: 'One colour, for print.', file: file( 'dashboard-logo-ink' ), on: 'grey', width: 264, height: 32 },
	{ name: 'Dashboard logo, white', text: 'One colour, for photos and colour blocks.', file: file( 'dashboard-logo-white' ), on: 'vermilion', width: 264, height: 32 },
	{ name: 'Dashboard wordmark, dark', text: 'Collections Dashboard in outlined Outfit, no mark.', file: file( 'dashboard-wordmark-dark' ), on: 'grey', width: 236, height: 24 },
	{ name: 'Dashboard wordmark, light', text: 'Collections Dashboard in outlined Outfit, no mark.', file: file( 'dashboard-wordmark-light' ), on: 'dark', width: 236, height: 24 },
	{ name: 'Mark, ink', text: 'For one-colour print.', file: file( 'mark-ink' ), on: 'grey', width: 88, height: 88 },
	{ name: 'Mark, reversed', text: 'Glazes turned light, for dark backgrounds.', file: file( 'mark-reversed' ), on: 'dark', width: 88, height: 88 },
	{ name: 'Mark, white', text: 'For colour blocks and photos.', file: file( 'mark-white' ), on: 'vermilion', width: 88, height: 88 },
	{ name: 'App icon, vermilion', text: '1024 × 1024 PNG and scalable SVG.', file: file( 'app-icon-vermilion' ), on: 'grey', width: 96, height: 96 },
	{ name: 'App icon, dark', text: '1024 × 1024 PNG and scalable SVG.', file: file( 'app-icon-dark' ), on: 'grey', width: 96, height: 96 },
	{ name: 'Favicon', text: 'SVG and ICO, 16 to 48 px.', file: file( 'favicon' ), on: 'grey', width: 48, height: 48, types: [ 'svg', 'ico' ] },
];

export const files: DownloadFile[] = [
	{ name: 'Social card', text: 'JPG, 1200 × 630', href: file( 'social-card.jpg' ) },
	{ name: 'Plugin directory banner', text: 'PNG, 1544 × 500', href: file( 'plugin-banner-1544x500.png' ) },
	{ name: 'Plugin directory banner, small', text: 'PNG, 772 × 250', href: file( 'plugin-banner-772x250.png' ) },
	{ name: 'Plugin directory icon', text: 'PNG, 256 × 256', href: file( 'plugin-icon-256.png' ) },
	{ name: 'Plugin directory icon, small', text: 'PNG, 128 × 128', href: file( 'plugin-icon-128.png' ) },
	{ name: 'Apple touch icon', text: 'PNG, 180 × 180', href: file( 'apple-touch-icon.png' ) },
	{ name: 'Colour palette', text: 'JSON, tokens for light and dark', href: file( 'colours.json' ) },
];

export const colours: Colour[] = [
	{ name: 'Vermilion', value: '#F0441A' },
	{ name: 'Navy', value: '#14215E' },
	{ name: 'Fired', value: '#AD3113' },
	{ name: 'Ink', value: '#141414' },
	{ name: 'Paper', value: '#FAFAFA' },
	{ name: 'Dark canvas', value: '#161616' },
	{ name: 'Light ink', value: '#F2F2F2' },
];
