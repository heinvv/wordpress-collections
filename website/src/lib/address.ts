/** The full address of a page or file. Without SITE_URL, that is the address on your own computer. */
export function address( path: string, site: URL | undefined ): string {
	return new URL( path, site ?? 'http://localhost:4321' ).href;
}

/** `/docs/guide/` has its share image at `/share/docs/guide.jpg`. */
export function shareImagePath( path: string ): string {
	return `/share${ path.replace( /\/$/, '' ) }.jpg`;
}
