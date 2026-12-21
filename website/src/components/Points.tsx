import SectionTitle from './SectionTitle';
import './Points.css';

interface Props {
	/** The part of the address after #, for links to this section. */
	id?: string;
	title: string;
	points: Array<{ title: string; text: string }>;
}

/** A numbered row of short points. */
export default function Points( { id, title, points }: Props ) {
	return (
		<section className="points" id={ id }>
			<SectionTitle>{ title }</SectionTitle>
			<ol className="plain-list points__list">
				{ points.map( ( point, i ) => (
					<li className="points__point" key={ point.title }>
						<span className="points__number mono" aria-hidden="true">{ `0${ i + 1 }` }</span>
						<h3>{ point.title }</h3>
						<p className="points__text">{ point.text }</p>
					</li>
				) ) }
			</ol>
		</section>
	);
}
