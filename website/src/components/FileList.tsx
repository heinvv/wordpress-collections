import './FileList.css';

export interface DownloadFile { name: string; text: string; href: string }

/** Files to download, one per line. */
export default function FileList( { files }: { files: DownloadFile[] } ) {
	return (
		<ul className="plain-list file-list">
			{ files.map( ( { name, text, href } ) => (
				<li key={ href }><a className="file-list__file" href={ href } download><span>{ name }<small className="file-list__about muted">{ text }</small></span><span aria-hidden="true">↓</span></a></li>
			) ) }
		</ul>
	);
}
