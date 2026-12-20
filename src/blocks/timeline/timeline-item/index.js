import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InnerBlocks,
	RichText,
	MediaUpload,
	MediaUploadCheck,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { ABInspectorGroups } from '../../../components/ABInspectorGroups';
import { IconControl } from '../../../components/IconControl';
import { color } from '../../../components/designParts';
import { useIconNode } from '../../../components/useCustomIcons';
import { innerBlocksDeprecation } from '../../../components/deprecations';
import { BlockIcon } from '../../../blockIcons';
import metadata from './block.json';

const TEMPLATE = [
	[ 'axiom-blocks/advanced-heading', { tagName: 'h3' } ],
	[ 'core/paragraph' ],
];

const DESIGN = {
	block: 'tl-item',
	targets: [
		{
			noun: __( 'Marker', 'axiom-blocks' ),
			colors: [ color( 'markerColor', __( 'Icon', 'axiom-blocks' ) ) ],
			background: { bind: 'markerBg' },
		},
		{
			noun: __( 'Card', 'axiom-blocks' ),
			colors: [
				color( 'cardBorderColor', __( 'Border', 'axiom-blocks' ) ),
			],
			background: { bind: 'cardBg' },
		},
	],
};

/* Mirrors render.php. */
export function itemVars( a ) {
	return {
		'--ab-tl-i-marker-color': a.markerColor || undefined,
		'--ab-tl-i-marker-bg': a.markerBg || undefined,
		'--ab-tl-i-card-bg': a.cardBg || undefined,
		'--ab-tl-i-card-bd-color': a.cardBorderColor || undefined,
	};
}

function MarkerPanel( { attributes, setAttributes, context, clientId } ) {
	const { markerIcon, markerImageId, markerImageUrl } = attributes;
	const type = context[ 'axiom-blocks/tlMarkerType' ] || 'dot';
	const parentId = useSelect(
		( select ) =>
			select( blockEditorStore ).getBlockRootClientId( clientId ),
		[ clientId ]
	);
	const { selectBlock } = useDispatch( blockEditorStore );

	return (
		<PanelBody title={ __( 'Marker', 'axiom-blocks' ) }>
			{ type === 'none' ? (
				<p className="ab-ctrl__help">
					{ __(
						'Markers are hidden on this timeline.',
						'axiom-blocks'
					) }
				</p>
			) : (
				<>
					<IconControl
						label={ __( 'Own icon', 'axiom-blocks' ) }
						value={ markerIcon }
						onChange={ ( v ) => setAttributes( { markerIcon: v } ) }
						clearable
						placeholder={ __( 'Same as timeline', 'axiom-blocks' ) }
					/>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ markerImageId }
							onSelect={ ( media ) =>
								setAttributes( {
									markerImageId: media.id,
									markerImageUrl:
										media.sizes?.thumbnail?.url ||
										media.url,
								} )
							}
							render={ ( { open } ) => (
								<div className="ab-btn-row">
									<button
										type="button"
										className="ab-btn ab-btn--secondary"
										onClick={ open }
									>
										{ markerImageUrl
											? __(
													'Replace image',
													'axiom-blocks'
											  )
											: __(
													'Use an image',
													'axiom-blocks'
											  ) }
									</button>
									{ markerImageUrl && (
										<button
											type="button"
											className="ab-btn ab-btn--danger"
											onClick={ () =>
												setAttributes( {
													markerImageId: 0,
													markerImageUrl: '',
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
					<p className="ab-ctrl__help">
						{ __(
							'An image wins over an icon. Size and shape come from the timeline.',
							'axiom-blocks'
						) }
					</p>
				</>
			) }
			{ parentId && (
				<button
					type="button"
					className="ab-btn"
					onClick={ () => selectBlock( parentId ) }
				>
					{ __( 'Select Timeline', 'axiom-blocks' ) }
				</button>
			) }
		</PanelBody>
	);
}

function MarkerGlyph( { attributes, context } ) {
	const resolveIcon = useIconNode();
	const type = context[ 'axiom-blocks/tlMarkerType' ] || 'dot';
	if ( attributes.markerImageUrl ) {
		return <img src={ attributes.markerImageUrl } alt="" />;
	}
	const slug =
		attributes.markerIcon ||
		( type === 'icon'
			? context[ 'axiom-blocks/tlMarkerIcon' ] || 'check'
			: '' );
	return slug ? resolveIcon( slug ) : null;
}

function TimelineItemEdit( props ) {
	const { attributes, setAttributes, context } = props;
	const layout = context[ 'axiom-blocks/tlLayout' ] || 'alternate';
	const opposite =
		layout !== 'horizontal' &&
		context[ 'axiom-blocks/tlDatePosition' ] === 'opposite';

	const blockProps = useBlockProps( {
		className: [ 'ab-tl__item', attributes.markerImageUrl && 'has-image' ]
			.filter( Boolean )
			.join( ' ' ),
		style: itemVars( attributes ),
	} );
	const { children, ...cardProps } = useInnerBlocksProps(
		{ className: 'ab-tl__card' },
		{ template: TEMPLATE, templateLock: false }
	);

	const date = (
		<RichText
			tagName="p"
			className="ab-tl__date"
			value={ attributes.date }
			onChange={ ( v ) => setAttributes( { date: v } ) }
			placeholder={ __( 'Date', 'axiom-blocks' ) }
			allowedFormats={ [] }
			disableLineBreaks
		/>
	);

	return (
		<>
			<ABInspectorGroups
				attributes={ attributes }
				setAttributes={ setAttributes }
				design={ DESIGN }
				leading={ <MarkerPanel { ...props } /> }
				spacing={ false }
			/>
			<li { ...blockProps }>
				<span className="ab-tl__rail" aria-hidden="true" />
				<span className="ab-tl__marker" aria-hidden="true">
					<MarkerGlyph
						attributes={ attributes }
						context={ context }
					/>
				</span>
				{ opposite && date }
				<div { ...cardProps }>
					{ ! opposite && date }
					{ children }
				</div>
			</li>
		</>
	);
}

export const TimelineItem = {
	name: 'axiom-blocks/timeline-item',
	settings: {
		title: __( 'Timeline Event', 'axiom-blocks' ),
		description: __(
			'One dated event in a Timeline. Holds any blocks.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="timeline-item" />,
		edit: TimelineItemEdit,
		save: ( { attributes } ) => (
			<div { ...useBlockProps.save( { className: 'ab-tl__item' } ) }>
				{ attributes.date && (
					<RichText.Content
						tagName="p"
						className="ab-tl__date"
						value={ attributes.date }
					/>
				) }
				<InnerBlocks.Content />
			</div>
		),
		deprecated: [
			innerBlocksDeprecation( {
				attributes: metadata.attributes,
				supports: metadata.supports,
			} ),
		],
	},
};
