import { __, sprintf } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import { FocalPointPicker, PanelBody } from '@wordpress/components';
import {
	ABSubAccordion,
	ABTextareaControl,
	ABTextControl,
	ABToggleControl,
} from '../../../components/ABControls';
import { IconControl } from '../../../components/IconControl';
import { useIconNode } from '../../../components/useCustomIcons';
import { nullSaveDeprecation } from '../../../components/deprecations';
import { BlockIcon } from '../../../blockIcons';
import { siteFor } from '../links';
import metadata from './block.json';

/* Mirrors render.php. */
const initialsOf = ( name ) =>
	name
		.trim()
		.split( /\s+/ )
		.slice( 0, 2 )
		.map( ( word ) => Array.from( word )[ 0 ] || '' )
		.join( '' );
const hueOf = ( name ) =>
	( new TextEncoder().encode( name.trim() ).reduce( ( a, b ) => a + b, 0 ) *
		47 ) %
	360;
const plainText = ( html ) =>
	new window.DOMParser().parseFromString( html || '', 'text/html' ).body
		.textContent;

const toFocus = ( { x, y } ) =>
	`${ Math.round( x * 100 ) }% ${ Math.round( y * 100 ) }%`;
const fromFocus = ( value ) => {
	const [ x, y ] = ( value || '50% 50%' ).split( ' ' ).map( parseFloat );
	return { x: x / 100, y: y / 100 };
};

function PhotoPanel( { attributes, setAttributes } ) {
	const { photoId, photoUrl, photoAlt, photoFocus } = attributes;
	return (
		<PanelBody title={ __( 'Photo', 'axiom-blocks' ) }>
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ photoId }
					onSelect={ ( media ) =>
						setAttributes( {
							photoId: media.id,
							photoUrl: media.url,
							photoAlt: media.alt || '',
							photoFocus: '',
						} )
					}
					render={ ( { open } ) => (
						<div className="ab-btn-row">
							<button
								type="button"
								className="ab-btn ab-btn--secondary"
								onClick={ open }
							>
								{ photoUrl
									? __( 'Replace', 'axiom-blocks' )
									: __( 'Select image', 'axiom-blocks' ) }
							</button>
							{ photoUrl && (
								<button
									type="button"
									className="ab-btn ab-btn--danger"
									onClick={ () =>
										setAttributes( {
											photoId: 0,
											photoUrl: '',
											photoAlt: '',
											photoFocus: '',
										} )
									}
								>
									{ __( 'Remove', 'axiom-blocks' ) }
								</button>
							) }
						</div>
					) }
				/>
			</MediaUploadCheck>
			{ photoUrl ? (
				<>
					<ABTextControl
						label={ __( 'Alt text', 'axiom-blocks' ) }
						value={ photoAlt }
						onChange={ ( v ) => setAttributes( { photoAlt: v } ) }
						help={ __(
							'Leave empty to use the name.',
							'axiom-blocks'
						) }
					/>
					<FocalPointPicker
						__nextHasNoMarginBottom
						label={ __( 'Focal point', 'axiom-blocks' ) }
						url={ photoUrl }
						value={ fromFocus( photoFocus ) }
						onChange={ ( v ) =>
							setAttributes( { photoFocus: toFocus( v ) } )
						}
					/>
				</>
			) : (
				<p className="ab-ctrl__help">
					{ __(
						'Without a photo, the card shows initials.',
						'axiom-blocks'
					) }
				</p>
			) }
		</PanelBody>
	);
}

function LinksPanel( { attributes, setAttributes } ) {
	const { links, linkUrl, linkNewTab } = attributes;
	const setLinks = ( next ) => setAttributes( { links: next } );
	const patch = ( i, change ) =>
		setLinks(
			links.map( ( l, n ) => ( n === i ? { ...l, ...change } : l ) )
		);
	const move = ( i, to ) => {
		const next = [ ...links ];
		next.splice( to, 0, next.splice( i, 1 )[ 0 ] );
		setLinks( next );
	};

	return (
		<PanelBody
			title={ __( 'Links', 'axiom-blocks' ) }
			initialOpen={ false }
		>
			<ABTextControl
				label={ __( 'Profile link', 'axiom-blocks' ) }
				value={ linkUrl }
				onChange={ ( v ) => setAttributes( { linkUrl: v } ) }
				placeholder="https://"
				type="url"
				help={ __( 'Links the photo and the name.', 'axiom-blocks' ) }
			/>
			{ linkUrl && (
				<ABToggleControl
					label={ __( 'Open in new tab', 'axiom-blocks' ) }
					checked={ !! linkNewTab }
					onChange={ ( v ) => setAttributes( { linkNewTab: v } ) }
				/>
			) }
			{ links.map( ( link, i ) => {
				const site = siteFor( link.url );
				return (
					<ABSubAccordion
						key={ i }
						title={
							link.label ||
							( link.url
								? site.label
								: __( 'New link', 'axiom-blocks' ) )
						}
						defaultOpen={ ! link.url }
					>
						<ABTextControl
							label={ __( 'Address', 'axiom-blocks' ) }
							value={ link.url }
							onChange={ ( v ) => patch( i, { url: v } ) }
							placeholder="https://linkedin.com/in/…"
							help={ __(
								'Start with mailto: for an email address or tel: for a phone number.',
								'axiom-blocks'
							) }
						/>
						<IconControl
							value={ link.icon || '' }
							onChange={ ( v ) => patch( i, { icon: v } ) }
							fallback={ site.icon }
							clearable
						/>
						<ABTextControl
							label={ __( 'Label', 'axiom-blocks' ) }
							value={ link.label }
							onChange={ ( v ) => patch( i, { label: v } ) }
							placeholder={ site.label }
						/>
						<div className="ab-btn-row">
							<button
								type="button"
								className="ab-btn ab-btn--secondary"
								disabled={ i === 0 }
								onClick={ () => move( i, i - 1 ) }
							>
								{ __( 'Up', 'axiom-blocks' ) }
							</button>
							<button
								type="button"
								className="ab-btn ab-btn--secondary"
								disabled={ i === links.length - 1 }
								onClick={ () => move( i, i + 1 ) }
							>
								{ __( 'Down', 'axiom-blocks' ) }
							</button>
							<button
								type="button"
								className="ab-btn ab-btn--danger"
								onClick={ () =>
									setLinks(
										links.filter( ( _, n ) => n !== i )
									)
								}
							>
								{ __( 'Remove', 'axiom-blocks' ) }
							</button>
						</div>
					</ABSubAccordion>
				);
			} ) }
			<button
				type="button"
				className="ab-btn ab-btn--secondary"
				onClick={ () => setLinks( [ ...links, { url: '' } ] ) }
			>
				{ __( 'Add link', 'axiom-blocks' ) }
			</button>
		</PanelBody>
	);
}

function TeamMemberEdit( { attributes, setAttributes, context } ) {
	const {
		name,
		role,
		caption,
		bio,
		fullBio,
		photoUrl,
		photoAlt,
		photoFocus,
	} = attributes;
	const resolveIcon = useIconNode();
	const ctx = ( key ) => context[ `axiom-blocks/team${ key }` ];
	const plain = plainText( name );

	const text = ( key, value, tagName, placeholder ) => (
		<RichText
			tagName={ tagName }
			className={ `ab-team__${ key }` }
			value={ value }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
			placeholder={ placeholder }
			allowedFormats={
				key === 'bio' ? [ 'core/bold', 'core/italic', 'core/link' ] : []
			}
		/>
	);

	const links = ctx( 'ShowLinks' ) && attributes.links.length > 0 && (
		<ul className="ab-team__links">
			{ attributes.links.map( ( link, i ) => {
				const site = siteFor( link.url );
				return (
					<li key={ i }>
						<span
							className="ab-team__link"
							title={ link.label || site.label }
							style={
								site.color
									? { '--ab-team-brand': site.color }
									: undefined
							}
						>
							{ resolveIcon( link.icon || site.icon ) }
						</span>
					</li>
				);
			} ) }
		</ul>
	);

	return (
		<>
			<InspectorControls>
				<PhotoPanel { ...{ attributes, setAttributes } } />
				<LinksPanel { ...{ attributes, setAttributes } } />
				<PanelBody
					title={ __( 'Full bio', 'axiom-blocks' ) }
					initialOpen={ false }
				>
					<ABTextareaControl
						label={ __( 'Full bio', 'axiom-blocks' ) }
						value={ fullBio }
						onChange={ ( v ) => setAttributes( { fullBio: v } ) }
						help={ __(
							'Opens in a popup. Leave a blank line between paragraphs.',
							'axiom-blocks'
						) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps( { className: 'ab-team__card' } ) }>
				<div className="ab-team__photo">
					{ photoUrl ? (
						<img
							src={ photoUrl }
							alt={ photoAlt || plain }
							style={ {
								objectPosition: photoFocus || undefined,
							} }
						/>
					) : (
						<span
							className="ab-team__initials"
							style={ { '--ab-team-hue': hueOf( plain ) } }
						>
							{ initialsOf( plain ) }
						</span>
					) }
					{ ctx( 'LinksPosition' ) === 'photo' && links }
				</div>
				<div className="ab-team__body">
					{ text(
						'name',
						name,
						ctx( 'NameTag' ) || 'h3',
						__( 'Name', 'axiom-blocks' )
					) }
					{ ctx( 'ShowRole' ) &&
						text(
							'role',
							role,
							'p',
							__( 'Role', 'axiom-blocks' )
						) }
					{ ctx( 'ShowCaption' ) &&
						text(
							'caption',
							caption,
							'p',
							__( 'Caption', 'axiom-blocks' )
						) }
					{ ctx( 'ShowBio' ) &&
						text(
							'bio',
							bio,
							'p',
							__( 'Short bio…', 'axiom-blocks' )
						) }
					{ fullBio && (
						<span className="ab-team__more">
							{ ctx( 'MoreText' ) ||
								__( 'Read more', 'axiom-blocks' ) }
						</span>
					) }
					{ ctx( 'ShowDivider' ) && (
						<span className="ab-team__divider" />
					) }
					{ ctx( 'LinksPosition' ) !== 'photo' && links }
				</div>
			</div>
		</>
	);
}

export const TeamMember = {
	name: 'axiom-blocks/team-member',
	settings: {
		title: __( 'Team Member', 'axiom-blocks' ),
		description: __(
			'One person in a Team Members block.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="team-member" />,
		__experimentalLabel: ( { name } ) =>
			name
				? sprintf(
						/* translators: %s: person's name. */
						__( 'Team Member: %s', 'axiom-blocks' ),
						plainText( name )
				  )
				: undefined,
		edit: TeamMemberEdit,
		// Plain text that stays on the page if the plugin is turned off.
		save: ( { attributes } ) => {
			const { name, role, caption, bio, fullBio, photoUrl, photoAlt } =
				attributes;
			const line = ( key, value ) =>
				value && (
					<RichText.Content
						tagName="p"
						className={ `ab-team__${ key }` }
						value={ value }
					/>
				);
			return (
				<div
					{ ...useBlockProps.save( { className: 'ab-team__card' } ) }
				>
					{ photoUrl && <img src={ photoUrl } alt={ photoAlt } /> }
					{ line( 'name', name ) }
					{ line( 'role', role ) }
					{ line( 'caption', caption ) }
					{ line( 'bio', bio ) }
					{ fullBio && <p>{ fullBio }</p> }
				</div>
			);
		},
		deprecated: [
			nullSaveDeprecation( {
				attributes: metadata.attributes,
				supports: metadata.supports,
			} ),
		],
	},
};
