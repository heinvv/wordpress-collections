const LOCAL_ADDRESS = 'http://localhost:4321';

export function address( path: string, site: URL | undefined ): string {
	return new URL( path, site ?? LOCAL_ADDRESS ).href;
}

export function shareImagePath( path: string ): string {
	return `/share${ path.replace( /\/$/, '' ) }.jpg`;
}
