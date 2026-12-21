import Glazes from './Glazes';
import './Imagery.css';

/** Three examples of the abstract shapes of the brand. */
export default function Imagery() {
	return (
		<div className="imagery">
			<figure><Glazes as="picture" /><figcaption className="imagery__caption">Glaze bands</figcaption></figure>
			<figure><div className="imagery__picture imagery__picture--rings" /><figcaption className="imagery__caption">Fields of rings</figcaption></figure>
			<figure><div className="imagery__picture imagery__picture--soft" /><figcaption className="imagery__caption">Soft field</figcaption></figure>
		</div>
	);
}
