import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import {
	useBlockProps,
	MediaPlaceholder,
	MediaUpload,
	MediaUploadCheck,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { FocalPointPicker, PanelBody } from '@wordpress/components';
import {
	ABRangeControl,
	ABSelectControl,
	ABSubAccordion,
	ABTextareaControl,
	ABTextControl,
	ABToggleControl,
} from '../../components/ABControls';
import { ABInspectorGroups } from '../../components/ABInspectorGroups';
import { ABResponsive } from '../../components/ABResponsive';
import { color, corners, edge, px } from '../../components/designParts';
import { getSpacingStyle } from '../../components/SpacingPanel';
import { styleVars } from '../../components/styleVars';
import { resolveResponsive, useDeviceType } from '../../components/responsive';
import { ALIGN_FLEX_MAP } from '../../components/responsiveProps';
import { nullSaveDeprecation } from '../../components/deprecations';
import { BlockIcon } from '../../blockIcons';
import {
	DisabledBlockMessage,
	isBlockEnabled,
} from '../../components/DisabledBlockMessage';
import metadata from './block.json';
import VARS from './vars.json';

const options = ( pairs ) =>
	pairs.map( ( [ value, label ] ) => ( { value, label } ) );

const plainText = ( html ) =>
	new window.DOMParser().parseFromString( html || '', 'text/html' ).body
		.textContent;

/* Mirrors render.php. */
export const ratioNumber = ( ratio ) => {
	const [ w, h ] = String( ratio ).split( '/' ).map( parseFloat );
	return w > 0 && h > 0 ? Math.round( ( w / h ) * 10000 ) / 10000 : 1;
};
const clampCells = ( n ) =>
	Math.max( 1, Math.min( 4, parseInt( n, 10 ) || 1 ) );
const newId = () => `f${ Math.random().toString( 36 ).slice( 2, 8 ) }`;

const fromMedia = ( m, old = {} ) => ( {
	filters: [],
	link: '',
	focus: '',
	cols: 1,
	rows: 1,
	...old,
	id: m.id,
	url: m.sizes?.large?.url || m.url,
	alt: old.alt ?? m.alt ?? '',
	caption: old.caption ?? plainText( m.caption ),
	w: m.width || m.media_details?.width || 0,
	h: m.height || m.media_details?.height || 0,
} );

/* A button-like part: Filter button, Search field, Load more. */
const control = ( p, states = [] ) => ( {
	states,
	colors: [ color( `${ p }Color` ) ],
	background: { bind: `${ p }Bg` },
	typography: p,
	border: edge( p, states.length ? { stateBind: {} } : {} ),
	radius: corners( p, { defaults: '999px', max: 999 } ),
	padding: { type: `${ p }Padding` },
} );

const design = ( a ) => ( {
	block: 'ig',
	targets: [
		{
			noun: __( 'Photo', 'axiom-blocks' ),
			states: [ 'hover' ],
			border: edge( 'photo', { stateBind: {} } ),
			radius: corners( 'photo', { defaults: '8px' } ),
			shadow: { bind: 'photoShadow' },
		},
		{
			noun: __( 'Photo overlay', 'axiom-blocks' ),
			states: [ 'hover' ],
			background: {
				full: true,
				prefix: 'overlay',
				statePrefix: { hover: 'overlayHover' },
				image: false,
				overlay: false,
			},
		},
		a.captions !== 'none' && {
			noun: __( 'Caption', 'axiom-blocks' ),
			align: {
				bind: 'captionAlign',
				label: __( 'Alignment', 'axiom-blocks' ),
				full: false,
			},
			colors: [
				{
					...color( 'captionColor' ),
					fallback: a.captions === 'below' ? undefined : '#ffffff',
				},
			],
			background: { bind: 'captionBg' },
			typography: 'caption',
			padding: {
				type: 'captionPadding',
				defaults: a.captions === 'below' ? '8px 0' : '12px 16px',
			},
		},
		a.showFilters &&
			a.filters.length > 0 && {
				noun: __( 'Filter button', 'axiom-blocks' ),
				...control( 'filter', [ 'hover', 'active' ] ),
				ranges: [
					px( 'filterGap', __( 'Gap', 'axiom-blocks' ), 48, {
						default: 8,
					} ),
				],
			},
		a.showSearch && {
			noun: __( 'Search field', 'axiom-blocks' ),
			...control( 'search' ),
		},
		a.perPage > 0 && {
			noun: __( 'Load more', 'axiom-blocks' ),
			...control( 'more', [ 'hover' ] ),
		},
		a.clickAction === 'lightbox' && {
			noun: __( 'Lightbox', 'axiom-blocks' ),
			colors: [
				{ ...color( 'lightboxColor' ), fallback: '#ffffff' },
				{
					...color( 'lightboxIcon', __( 'Icons', 'axiom-blocks' ) ),
					fallback: '#ffffff',
				},
				{
					...color(
						'lightboxBackdrop',
						__( 'Backdrop', 'axiom-blocks' )
					),
					fallback: '#0b0b0ff5',
				},
			],
		},
	].filter( Boolean ),
} );

function PhotosPanel( { attributes, setAttributes, picked, setPicked } ) {
	const { images, filters, layout, ratio, clickAction } = attributes;
	const setImages = ( next ) => setAttributes( { images: next } );
	const img = images[ picked ];
	const patch = ( change ) =>
		setImages(
			images.map( ( x, n ) => ( n === picked ? { ...x, ...change } : x ) )
		);
	const move = ( to ) => {
		const next = [ ...images ];
		next.splice( to, 0, next.splice( picked, 1 )[ 0 ] );
		setImages( next );
		setPicked( to );
	};
	const onSelect = ( media ) => {
		const byId = Object.fromEntries( images.map( ( x ) => [ x.id, x ] ) );
		setImages( media.map( ( m ) => fromMedia( m, byId[ m.id ] ) ) );
	};
	const toggleFilter = ( id ) => {
		const has = ( img.filters || [] ).includes( id );
		patch( {
			filters: has
				? img.filters.filter( ( f ) => f !== id )
				: [ ...( img.filters || [] ), id ],
		} );
	};
	const [ fx, fy ] = ( img?.focus || '50% 50%' )
		.split( ' ' )
		.map( ( v ) => parseFloat( v ) / 100 );

	return (
		<PanelBody title={ __( 'Photos', 'axiom-blocks' ) }>
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					multiple
					gallery
					value={ images.map( ( x ) => x.id ).filter( Boolean ) }
					onSelect={ onSelect }
					render={ ( { open } ) => (
						<div className="ab-btn-row">
							<button
								type="button"
								className="ab-btn ab-btn--secondary"
								onClick={ open }
							>
								{ images.length
									? __( 'Add or edit photos', 'axiom-blocks' )
									: __( 'Select photos', 'axiom-blocks' ) }
							</button>
						</div>
					) }
				/>
			</MediaUploadCheck>
			{ images.length > 0 && (
				<div className="ab-ig-strip">
					{ images.map( ( x, n ) => (
						<button
							key={ `${ x.id }-${ n }` }
							type="button"
							className={ n === picked ? 'is-picked' : '' }
							aria-pressed={ n === picked }
							aria-label={ sprintf(
								/* translators: %d: photo number. */
								__( 'Photo %d', 'axiom-blocks' ),
								n + 1
							) }
							onClick={ () => setPicked( n ) }
						>
							<img src={ x.url } alt="" />
						</button>
					) ) }
				</div>
			) }
			{ img && (
				<>
					<ABTextControl
						label={ __( 'Alt text', 'axiom-blocks' ) }
						value={ img.alt }
						onChange={ ( v ) => patch( { alt: v } ) }
						help={ __(
							'Describes the photo for screen readers.',
							'axiom-blocks'
						) }
					/>
					<ABTextareaControl
						label={ __( 'Caption', 'axiom-blocks' ) }
						value={ img.caption }
						onChange={ ( v ) => patch( { caption: v } ) }
					/>
					<div className="ab-ctrl">
						<span className="ab-ctrl__label">
							{ __( 'Filters', 'axiom-blocks' ) }
						</span>
						{ filters.length ? (
							<div className="ab-ig-filter-picks">
								{ filters.map( ( f ) => (
									<button
										key={ f.id }
										type="button"
										aria-pressed={ (
											img.filters || []
										).includes( f.id ) }
										onClick={ () => toggleFilter( f.id ) }
									>
										{ f.label || f.id }
									</button>
								) ) }
							</div>
						) : (
							<p className="ab-ctrl__help">
								{ __(
									'Add filters in the Filters panel, then tag each photo here.',
									'axiom-blocks'
								) }
							</p>
						) }
					</div>
					{ clickAction === 'link' && (
						<ABTextControl
							label={ __( 'Link', 'axiom-blocks' ) }
							value={ img.link }
							type="url"
							placeholder="https://"
							onChange={ ( v ) => patch( { link: v } ) }
							help={ __(
								'Without a link, this photo does nothing when clicked.',
								'axiom-blocks'
							) }
						/>
					) }
					{ ( layout === 'justified' ||
						( layout === 'grid' && ratio !== 'auto' ) ) && (
						<FocalPointPicker
							__nextHasNoMarginBottom
							label={ __( 'Focal point', 'axiom-blocks' ) }
							url={ img.url }
							value={ { x: fx, y: fy } }
							onChange={ ( v ) =>
								patch( {
									focus: `${ Math.round(
										v.x * 100
									) }% ${ Math.round( v.y * 100 ) }%`,
								} )
							}
						/>
					) }
					{ layout === 'grid' && (
						<>
							<ABRangeControl
								label={ __( 'Width in cells', 'axiom-blocks' ) }
								value={ clampCells( img.cols ) }
								min={ 1 }
								max={ 4 }
								unit=""
								onChange={ ( v ) =>
									patch( { cols: clampCells( v ) } )
								}
							/>
							<ABRangeControl
								label={ __(
									'Height in cells',
									'axiom-blocks'
								) }
								value={ clampCells( img.rows ) }
								min={ 1 }
								max={ 4 }
								unit=""
								onChange={ ( v ) =>
									patch( { rows: clampCells( v ) } )
								}
							/>
						</>
					) }
					<div className="ab-btn-row">
						<button
							type="button"
							className="ab-btn ab-btn--secondary"
							disabled={ picked === 0 }
							onClick={ () => move( picked - 1 ) }
						>
							{ __( 'Earlier', 'axiom-blocks' ) }
						</button>
						<button
							type="button"
							className="ab-btn ab-btn--secondary"
							disabled={ picked === images.length - 1 }
							onClick={ () => move( picked + 1 ) }
						>
							{ __( 'Later', 'axiom-blocks' ) }
						</button>
						<button
							type="button"
							className="ab-btn ab-btn--danger"
							onClick={ () => {
								setImages(
									images.filter( ( _, n ) => n !== picked )
								);
								setPicked( Math.max( 0, picked - 1 ) );
							} }
						>
							{ __( 'Remove', 'axiom-blocks' ) }
						</button>
					</div>
				</>
			) }
		</PanelBody>
	);
}

function FiltersPanel( { attributes, setAttributes } ) {
	const a = attributes;
	const setFilters = ( next ) => setAttributes( { filters: next } );
	const patch = ( i, change ) =>
		setFilters(
			a.filters.map( ( f, n ) => ( n === i ? { ...f, ...change } : f ) )
		);
	const move = ( i, to ) => {
		const next = [ ...a.filters ];
		next.splice( to, 0, next.splice( i, 1 )[ 0 ] );
		setFilters( next );
	};
	const remove = ( i ) => {
		const id = a.filters[ i ].id;
		setAttributes( {
			filters: a.filters.filter( ( _, n ) => n !== i ),
			images: a.images.map( ( x ) => ( {
				...x,
				filters: ( x.filters || [] ).filter( ( f ) => f !== id ),
			} ) ),
			startFilter: a.startFilter === id ? '' : a.startFilter,
		} );
	};

	return (
		<PanelBody
			title={ __( 'Filters', 'axiom-blocks' ) }
			initialOpen={ false }
		>
			<ABToggleControl
				label={ __( 'Show filters', 'axiom-blocks' ) }
				checked={ !! a.showFilters }
				onChange={ ( v ) => setAttributes( { showFilters: v } ) }
			/>
			{ a.showFilters && (
				<>
					{ a.filters.map( ( f, i ) => (
						<ABSubAccordion
							key={ f.id }
							title={
								f.label || __( 'New filter', 'axiom-blocks' )
							}
							defaultOpen={ ! f.label }
						>
							<ABTextControl
								label={ __( 'Name', 'axiom-blocks' ) }
								value={ f.label }
								onChange={ ( v ) => patch( i, { label: v } ) }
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
									disabled={ i === a.filters.length - 1 }
									onClick={ () => move( i, i + 1 ) }
								>
									{ __( 'Down', 'axiom-blocks' ) }
								</button>
								<button
									type="button"
									className="ab-btn ab-btn--danger"
									onClick={ () => remove( i ) }
								>
									{ __( 'Remove', 'axiom-blocks' ) }
								</button>
							</div>
						</ABSubAccordion>
					) ) }
					<button
						type="button"
						className="ab-btn ab-btn--secondary"
						onClick={ () =>
							setFilters( [
								...a.filters,
								{ id: newId(), label: '' },
							] )
						}
					>
						{ __( 'Add filter', 'axiom-blocks' ) }
					</button>
					{ a.filters.length > 0 && (
						<>
							<ABToggleControl
								label={ __( '"All" button', 'axiom-blocks' ) }
								checked={ !! a.showAll }
								onChange={ ( v ) =>
									setAttributes( { showAll: v } )
								}
							/>
							{ a.showAll && (
								<ABTextControl
									label={ __( '"All" text', 'axiom-blocks' ) }
									value={ a.allText }
									placeholder={ __( 'All', 'axiom-blocks' ) }
									onChange={ ( v ) =>
										setAttributes( { allText: v } )
									}
								/>
							) }
							<ABSelectControl
								label={ __( 'Start on', 'axiom-blocks' ) }
								value={ a.startFilter }
								options={ [
									{
										value: '',
										label:
											a.allText ||
											__( 'All', 'axiom-blocks' ),
									},
									...a.filters.map( ( f ) => ( {
										value: f.id,
										label: f.label || f.id,
									} ) ),
								] }
								onChange={ ( v ) =>
									setAttributes( { startFilter: v } )
								}
							/>
							<ABResponsive
								{ ...{ attributes, setAttributes } }
								attrKey="filterAlign"
							>
								{ ( { value, setValue, inherited } ) => (
									<ABSelectControl
										label={ __(
											'Alignment',
											'axiom-blocks'
										) }
										value={ value || inherited || 'left' }
										options={ options( [
											[
												'left',
												__( 'Left', 'axiom-blocks' ),
											],
											[
												'center',
												__( 'Center', 'axiom-blocks' ),
											],
											[
												'right',
												__( 'Right', 'axiom-blocks' ),
											],
										] ) }
										onChange={ setValue }
									/>
								) }
							</ABResponsive>
						</>
					) }
				</>
			) }
			<ABToggleControl
				label={ __( 'Search field', 'axiom-blocks' ) }
				help={ __( 'Searches captions and alt text.', 'axiom-blocks' ) }
				checked={ !! a.showSearch }
				onChange={ ( v ) => setAttributes( { showSearch: v } ) }
			/>
			{ a.showSearch && (
				<ABTextControl
					label={ __( 'Placeholder', 'axiom-blocks' ) }
					value={ a.searchText }
					placeholder={ __( 'Search photos', 'axiom-blocks' ) }
					onChange={ ( v ) => setAttributes( { searchText: v } ) }
				/>
			) }
		</PanelBody>
	);
}

function GallerySettings( props ) {
	const { attributes, setAttributes } = props;
	const a = attributes;
	const sizes = useSelect(
		( select ) => select( blockEditorStore ).getSettings().imageSizes || [],
		[]
	);
	const select = ( key, label, pairs, help ) => (
		<ABSelectControl
			label={ label }
			value={ a[ key ] }
			options={ options( pairs ) }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
			help={ help }
		/>
	);
	const toggle = ( key, label ) => (
		<ABToggleControl
			label={ label }
			checked={ !! a[ key ] }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
		/>
	);
	const range = ( key, label, def, max, unit = 'px' ) => (
		<ABResponsive { ...{ attributes, setAttributes } } attrKey={ key }>
			{ ( { value, setValue, inherited } ) => (
				<ABRangeControl
					label={ label }
					value={ parseInt( value || inherited || def, 10 ) }
					min={ 0 }
					max={ max }
					unit={ unit }
					onChange={ ( v ) =>
						setValue( unit ? `${ v ?? 0 }${ unit }` : v || 1 )
					}
				/>
			) }
		</ABResponsive>
	);

	return (
		<>
			<PhotosPanel { ...props } />
			<PanelBody
				title={ __( 'Layout', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select(
					'layout',
					__( 'Layout', 'axiom-blocks' ),
					[
						[ 'grid', __( 'Grid', 'axiom-blocks' ) ],
						[ 'masonry', __( 'Masonry', 'axiom-blocks' ) ],
						[ 'justified', __( 'Justified rows', 'axiom-blocks' ) ],
					],
					a.layout === 'masonry'
						? __(
								'Photos run down each column, so the keyboard order also runs down each column.',
								'axiom-blocks'
						  )
						: undefined
				) }
				{ a.layout !== 'justified' && (
					<ABResponsive
						{ ...{ attributes, setAttributes } }
						attrKey="columns"
					>
						{ ( { value, setValue, inherited } ) => (
							<ABRangeControl
								label={ __( 'Columns', 'axiom-blocks' ) }
								value={ value || inherited || 3 }
								min={ 1 }
								max={ 8 }
								unit=""
								onChange={ ( v ) => setValue( v || 1 ) }
							/>
						) }
					</ABResponsive>
				) }
				{ range( 'gap', __( 'Gap', 'axiom-blocks' ), '16px', 80 ) }
				{ a.layout === 'justified' &&
					range(
						'rowHeight',
						__( 'Row height', 'axiom-blocks' ),
						'240px',
						600
					) }
				{ a.layout === 'grid' &&
					select( 'ratio', __( 'Ratio', 'axiom-blocks' ), [
						[ '1/1', '1:1' ],
						[ '4/3', '4:3' ],
						[ '3/2', '3:2' ],
						[ '16/9', '16:9' ],
						[ '3/4', '3:4' ],
						[ '2/3', '2:3' ],
						[ 'auto', __( 'Original', 'axiom-blocks' ) ],
					] ) }
				<ABSelectControl
					label={ __( 'Image size', 'axiom-blocks' ) }
					value={ a.imageSize }
					options={ sizes.map( ( s ) => ( {
						value: s.slug,
						label: s.name,
					} ) ) }
					onChange={ ( v ) => setAttributes( { imageSize: v } ) }
					help={ __(
						'The file loaded in the gallery. Browsers still pick a smaller one when it fits.',
						'axiom-blocks'
					) }
				/>
			</PanelBody>
			<FiltersPanel { ...props } />
			<PanelBody
				title={ __( 'Click', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'clickAction', __( 'On click', 'axiom-blocks' ), [
					[ 'lightbox', __( 'Open in lightbox', 'axiom-blocks' ) ],
					[ 'link', __( 'Follow link', 'axiom-blocks' ) ],
					[ 'none', __( 'Nothing', 'axiom-blocks' ) ],
				] ) }
				{ a.clickAction === 'lightbox' && (
					<>
						{ toggle(
							'lightboxCaption',
							__( 'Show caption', 'axiom-blocks' )
						) }
						{ toggle(
							'lightboxCounter',
							__( 'Show counter', 'axiom-blocks' )
						) }
						{ toggle(
							'lightboxThumbs',
							__( 'Show thumbnails', 'axiom-blocks' )
						) }
					</>
				) }
			</PanelBody>
			<PanelBody
				title={ __( 'Captions', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select(
					'captions',
					__( 'Show captions', 'axiom-blocks' ),
					[
						[ 'none', __( 'None', 'axiom-blocks' ) ],
						[ 'below', __( 'Below the photo', 'axiom-blocks' ) ],
						[ 'over', __( 'Over the photo', 'axiom-blocks' ) ],
						[ 'hover', __( 'On hover', 'axiom-blocks' ) ],
					],
					a.captions === 'hover'
						? __(
								'Touch screens always show them.',
								'axiom-blocks'
						  )
						: undefined
				) }
			</PanelBody>
			<PanelBody
				title={ __( 'Load more', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				<ABRangeControl
					label={ __( 'Photos at first', 'axiom-blocks' ) }
					value={ a.perPage }
					min={ 0 }
					max={ 48 }
					unit=""
					onChange={ ( v ) => setAttributes( { perPage: v || 0 } ) }
					help={ __( '0 shows every photo.', 'axiom-blocks' ) }
				/>
				{ a.perPage > 0 && (
					<>
						{ select(
							'moreMode',
							__( 'Show more', 'axiom-blocks' ),
							[
								[
									'button',
									__( 'With a button', 'axiom-blocks' ),
								],
								[
									'scroll',
									__( 'While scrolling', 'axiom-blocks' ),
								],
							]
						) }
						<ABTextControl
							label={ __( 'Button text', 'axiom-blocks' ) }
							value={ a.moreText }
							placeholder={ __( 'Load more', 'axiom-blocks' ) }
							onChange={ ( v ) =>
								setAttributes( { moreText: v } )
							}
							help={
								a.moreMode === 'scroll'
									? __(
											'After three batches the button appears, so the footer stays reachable.',
											'axiom-blocks'
									  )
									: undefined
							}
						/>
					</>
				) }
			</PanelBody>
			<PanelBody
				title={ __( 'Hover', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'photoEffect', __( 'Photo effect', 'axiom-blocks' ), [
					[ 'none', __( 'None', 'axiom-blocks' ) ],
					[ 'zoom-in', __( 'Zoom in', 'axiom-blocks' ) ],
					[ 'zoom-out', __( 'Zoom out', 'axiom-blocks' ) ],
					[ 'grayscale', __( 'Gray to color', 'axiom-blocks' ) ],
					[ 'sepia', __( 'Sepia to color', 'axiom-blocks' ) ],
					[ 'blur', __( 'Blur', 'axiom-blocks' ) ],
					[ 'rotate', __( 'Rotate', 'axiom-blocks' ) ],
					[ 'shine', __( 'Shine', 'axiom-blocks' ) ],
					[ 'slide', __( 'Slide', 'axiom-blocks' ) ],
				] ) }
			</PanelBody>
		</>
	);
}

export function galleryClasses( a ) {
	return [
		'ab-ig',
		`ab-ig--${ a.layout }`,
		`ab-ig--caption-${ a.captions }`,
		`ab-ig--fx-${ a.photoEffect }`,
		a.layout === 'grid' && a.ratio === 'auto' && 'ab-ig--ratio-auto',
	];
}

function GalleryView( { attributes, setAttributes, picked, setPicked } ) {
	const a = attributes;
	const device = useDeviceType();
	const [ picking, setActive ] = useState( null );
	const fallback =
		a.startFilter || ( a.showAll ? '' : a.filters[ 0 ]?.id || '' );
	const active =
		picking !== null &&
		( picking === ''
			? a.showAll
			: a.filters.some( ( f ) => f.id === picking ) )
			? picking
			: fallback;
	const filterAlign = resolveResponsive( a, 'filterAlign', device );
	let colsR;
	if ( device === 'Tablet' ) {
		colsR = a.columnsTablet;
	} else if ( device === 'Mobile' ) {
		colsR = a.columnsMobile || a.columnsTablet;
	}
	const blockProps = useBlockProps( {
		className: galleryClasses( a ).filter( Boolean ).join( ' ' ),
		style: {
			...styleVars( a, VARS, device ),
			'--ab-ig-cols': a.columns,
			'--ab-ig-cols-r': colsR || undefined,
			'--ab-ig-ar': ratioNumber( a.ratio ),
			'--ab-ig-filter-align': ALIGN_FLEX_MAP[ filterAlign ],
			...getSpacingStyle( a, device ),
		},
	} );

	if ( ! a.images.length ) {
		return (
			<div { ...blockProps }>
				<MediaPlaceholder
					icon={ <BlockIcon slug="image-gallery" /> }
					labels={ {
						title: __( 'Image Gallery', 'axiom-blocks' ),
						instructions: __(
							'Upload photos or pick them from the media library.',
							'axiom-blocks'
						),
					} }
					accept="image/*"
					allowedTypes={ [ 'image' ] }
					multiple
					onSelect={ ( media ) =>
						setAttributes( {
							images: media.map( ( m ) => fromMedia( m ) ),
						} )
					}
				/>
			</div>
		);
	}

	const showBar = ( a.showFilters && a.filters.length > 0 ) || a.showSearch;
	const shown = ( x ) => ! active || ( x.filters || [] ).includes( active );

	return (
		<div { ...blockProps }>
			{ showBar && (
				<div className="ab-ig__bar">
					{ a.showFilters && a.filters.length > 0 && (
						<div className="ab-ig__filters">
							{ a.showAll && (
								<button
									type="button"
									className="ab-ig__filter"
									aria-pressed={ ! active }
									onClick={ () => setActive( '' ) }
								>
									{ a.allText || __( 'All', 'axiom-blocks' ) }
								</button>
							) }
							{ a.filters.map( ( f ) => (
								<button
									key={ f.id }
									type="button"
									className="ab-ig__filter"
									aria-pressed={ active === f.id }
									onClick={ () => setActive( f.id ) }
								>
									{ f.label || f.id }
								</button>
							) ) }
						</div>
					) }
					{ a.showSearch && (
						<input
							type="search"
							className="ab-ig__search"
							placeholder={
								a.searchText ||
								__( 'Search photos', 'axiom-blocks' )
							}
							readOnly
						/>
					) }
				</div>
			) }
			<div className="ab-ig__grid">
				{ a.images.map( ( x, n ) => {
					const style = {};
					if ( a.layout === 'grid' ) {
						style[ '--c' ] = clampCells( x.cols );
						style[ '--r' ] = clampCells( x.rows );
					}
					if ( x.w && x.h ) {
						style[ '--w' ] =
							Math.round( ( x.w / x.h ) * 1000 ) / 1000;
					}
					return (
						// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-noninteractive-element-interactions -- picking a photo also works from the sidebar strip.
						<figure
							key={ `${ x.id }-${ n }` }
							className={ `ab-ig__item${
								n === picked ? ' is-picked' : ''
							}` }
							style={ style }
							hidden={ ! shown( x ) }
							onClick={ () => setPicked( n ) }
						>
							<span className="ab-ig__link">
								<img
									src={ x.url }
									alt={ x.alt || '' }
									style={
										x.focus
											? { objectPosition: x.focus }
											: undefined
									}
								/>
							</span>
							{ a.captions !== 'none' && x.caption && (
								<figcaption className="ab-ig__caption">
									{ x.caption }
								</figcaption>
							) }
						</figure>
					);
				} ) }
			</div>
			{ a.perPage > 0 && a.perPage < a.images.length && (
				<button type="button" className="ab-ig__more" tabIndex={ -1 }>
					{ a.moreText || __( 'Load more', 'axiom-blocks' ) }
				</button>
			) }
		</div>
	);
}

function GalleryEdit( props ) {
	const [ picked, setPicked ] = useState( 0 );
	if ( ! isBlockEnabled( 'image-gallery' ) ) {
		return <DisabledBlockMessage blockName="Image Gallery" />;
	}
	const shared = {
		...props,
		picked: Math.min(
			picked,
			Math.max( 0, props.attributes.images.length - 1 )
		),
		setPicked,
	};
	return (
		<>
			<ABInspectorGroups
				attributes={ props.attributes }
				setAttributes={ props.setAttributes }
				design={ design( props.attributes ) }
				leading={ <GallerySettings { ...shared } /> }
			/>
			<GalleryView { ...shared } />
		</>
	);
}

export const ImageGallery = {
	name: 'axiom-blocks/image-gallery',
	settings: {
		title: __( 'Image Gallery', 'axiom-blocks' ),
		description: __(
			'A photo gallery with filter buttons, search, grid, masonry or justified rows, load more and a lightbox.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="image-gallery" />,
		edit: GalleryEdit,
		save: ( { attributes } ) => (
			<div { ...useBlockProps.save( { className: 'ab-ig' } ) }>
				{ attributes.images.map( ( x, n ) => (
					<figure key={ n } className="ab-ig__item">
						<img src={ x.url } alt={ x.alt || '' } />
						{ x.caption && (
							<figcaption className="ab-ig__caption">
								{ x.caption }
							</figcaption>
						) }
					</figure>
				) ) }
			</div>
		),
		deprecated: [
			nullSaveDeprecation( {
				attributes: metadata.attributes,
				supports: metadata.supports,
			} ),
		],
	},
};
