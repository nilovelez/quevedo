/**
 * The writing editor.
 *
 * Built on the block editor components included in WordPress, without a build
 * step. The writer only sees a sheet of paper and a toolbar of elements.
 */
( function ( wp, config ) {
	const { createElement: el, useEffect, useLayoutEffect, useRef, useState } = wp.element;
	const { Button, DropdownMenu, Popover, Slot, SlotFillProvider, Snackbar, ToolbarButton } = wp.components;
	const { BlockCanvas, BlockEditorProvider, BlockList, RichText, useBlockProps, store: blockEditorStore } = wp.blockEditor;
	const { createBlock } = wp.blocks;
	const { RichTextData } = wp.richText;
	const { store: coreStore, useEntityBlockEditor, useEntityProp } = wp.coreData;
	const { useDispatch, useSelect, useRegistry } = wp.data;
	const { __, sprintf } = wp.i18n;

	const POST_ID = Number( config.postId );
	const SAVE_DELAY = 3000;
	const MAX_RETRY_DELAY = 60000;

	const ALLOWED_BLOCKS = [
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/list-item',
		'core/quote',
		'core/code',
		// Keeps the content of blocks that the writer does not know.
		'core/missing',
	];
	const ALLOWED_FORMATS = [ 'core/bold', 'core/italic', 'core/link' ];

	/* Writing environments. */

	const SANS = '-apple-system, BlinkMacSystemFont, "Inter", "Segoe UI", Roboto, sans-serif';
	const MONO = 'ui-monospace, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace';
	const SERIF = '"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif';
	const ENVIRONMENTS = {
		light: { label: __( 'Light', 'quevedo' ), font: SANS, paper: '#fff', ink: '#1e1e1e', link: '#2145e6' },
		sepia: { label: __( 'Sepia', 'quevedo' ), font: SERIF, paper: '#f8f1e3', ink: '#3b3226', link: '#8a4b12' },
		dark: { label: __( 'Dark', 'quevedo' ), font: SANS, paper: '#1c1d20', ink: '#d8d8d4', link: '#8fb4ff' },
	};

	function getCanvasStyles( { font, paper, ink, link } ) {
		return [
			{
				css: `
				body {
					background: ${ paper };
					box-sizing: border-box;
					color: ${ ink };
					caret-color: ${ ink };
					font-family: ${ font };
					font-size: 19px;
					line-height: 1.65;
					margin: 0;
					min-height: 100vh;
					padding: 8vh 24px 40vh;
				}
				@media (max-width: 782px) {
					body { padding: 24px 24px 32px; }
				}
				.quevedo-title,
				.is-root-container {
					margin: 0 auto;
					max-width: 680px;
				}
				.quevedo-title {
					background: transparent;
					border: 0;
					color: inherit;
					display: block;
					field-sizing: content;
					font: 700 38px/1.2 ${ font };
					margin-bottom: 28px;
					outline: 0;
					overflow: hidden;
					padding: 0;
					resize: none;
					width: 100%;
				}
				.quevedo-title::placeholder { color: ${ ink }; opacity: 0.35; }
				p, ul, ol, blockquote { margin: 0 0 1.1em; }
				h2, h3, h4, h5, h6 { line-height: 1.3; margin: 1.5em 0 0.5em; }
				h2 { font-size: 29px; }
				h3 { font-size: 25px; }
				h4 { font-size: 22px; }
				h5 { font-size: 19px; }
				h6 { font-size: 16px; }
				ul, ol { padding-left: 1.4em; }
				li ul, li ol { margin: 0; }
				blockquote { border-left: 3px solid ${ ink }; padding-left: 1.2em; }
				pre {
					background: color-mix(in srgb, ${ ink } 7%, transparent);
					border-radius: 4px;
					font: 16px/1.55 ${ MONO };
					margin: 0 0 1.4em;
					padding: 0.9em 1.1em;
					tab-size: 4;
				}
				pre code { background: none; display: block; font: inherit; overflow-wrap: anywhere; }
				a { color: ${ link }; }
				/* No block outlines or hints: this is a sheet of paper. */
				.block-editor-block-list__block::after { display: none !important; }
				[data-rich-text-placeholder]::after { content: none !important; }
				/* The browser already shows the selected text, unless whole elements are selected. */
				.is-multi-selected:not(.is-partially-selected) { background: color-mix(in srgb, ${ link } 25%, transparent); }
				`,
			},
		];
	}

	/* Only the elements that the writer needs. */

	// The code block of WordPress, but only with plain text: no bold, italic or links.
	function CodeEdit( { attributes, setAttributes, onRemove, insertBlocksAfter, mergeBlocks } ) {
		return el(
			'pre',
			useBlockProps( { spellCheck: false } ),
			el( RichText, {
				tagName: 'code',
				identifier: 'content',
				'aria-label': __( 'Code', 'quevedo' ),
				value: attributes.content,
				onChange: ( content ) => setAttributes( { content } ),
				onRemove,
				onMerge: mergeBlocks,
				allowedFormats: [],
				preserveWhiteSpace: true,
				style: { whiteSpace: 'break-spaces' },
				__unstablePastePlainText: true,
				// Enter on the second empty line goes back to the text.
				__unstableOnSplitAtDoubleLineEnd: () => insertBlocksAfter( createBlock( 'core/paragraph' ) ),
			} )
		);
	}

	// WordPress has Markdown shortcuts for the start of a line, but not for bold and
	// italic. They work when the last asterisk is typed: *italic*, **bold**, or both
	// with three. Not in the middle of a word, so that 2*3*4 stays as it is.
	const EMPHASIS = /(?:^|[^*\p{L}\p{N}])(\*{1,3})([^\s*](?:[^*\n]*[^\s*])?)\1$/u;

	function applyEmphasis( value ) {
		const { remove, applyFormat } = wp.richText;
		const [ , marks, content ] = value.text.slice( 0, value.start ).match( EMPHASIS ) || [];
		if ( ! marks || value.start !== value.end ) {
			return value;
		}
		const end = value.start - 2 * marks.length;
		const start = end - content.length;
		let result = remove( value, start, start + marks.length );
		result = remove( result, end, end + marks.length );
		if ( 1 !== marks.length ) {
			result = applyFormat( result, { type: 'core/bold' }, start, end );
		}
		if ( 2 !== marks.length ) {
			result = applyFormat( result, { type: 'core/italic' }, start, end );
		}
		return result;
	}

	function registerElements() {
		wp.hooks.addFilter( 'blocks.registerBlockType', 'quevedo/headings', ( settings, name ) => {
			if ( 'core/heading' !== name || ! settings.transforms ) {
				return settings;
			}
			const from = settings.transforms.from
				// No Markdown shortcut for level 1.
				.filter( ( { type, prefix } ) => 'prefix' !== type || '#' !== prefix )
				.map( ( transform ) => {
					// Nor keyboard shortcut.
					if ( transform.shortcuts ) {
						return {
							...transform,
							shortcuts: transform.shortcuts.filter( ( { variationName } ) => 'h1' !== variationName ),
						};
					}
					if ( 'raw' !== transform.type ) {
						return transform;
					}
					// Pasted level 1 headings become level 2.
					return {
						...transform,
						transform: ( ...args ) => {
							const block = transform.transform( ...args );
							if ( 1 === block.attributes.level ) {
								block.attributes.level = 2;
							}
							return block;
						},
					};
				} );
			const variations = settings.variations?.filter( ( variation ) => 'h1' !== variation.name );
			return { ...settings, variations, transforms: { ...settings.transforms, from } };
		} );

		wp.hooks.addFilter( 'blocks.registerBlockType', 'quevedo/code', ( settings, name ) =>
			'core/code' === name ? { ...settings, edit: CodeEdit } : settings
		);

		// No "/" menu to insert blocks.
		wp.hooks.addFilter( 'editor.Autocomplete.completers', 'quevedo/completers', () => [] );

		wp.blockLibrary.registerCoreBlocks(
			wp.blockLibrary.__experimentalGetCoreBlocks().filter( ( { name } ) => ALLOWED_BLOCKS.includes( name ) )
		);

		wp.data
			.select( wp.richText.store )
			.getFormatTypes()
			.filter( ( { name } ) => ! ALLOWED_FORMATS.includes( name ) )
			.forEach( ( { name } ) => wp.richText.unregisterFormatType( name ) );

		// The same way in which WordPress adds its shortcut for code. One rule is enough for both formats.
		const { name, ...bold } = wp.richText.unregisterFormatType( 'core/bold' );
		wp.richText.registerFormatType( name, { ...bold, __unstableInputRule: applyEmphasis } );
	}

	/* Toolbar. */

	// The title of the post is the only level 1 heading.
	const HEADING_LEVELS = [ 2, 3, 4, 5, 6 ];
	const ELEMENTS = [
		{ id: 'paragraph', label: __( 'Text', 'quevedo' ) },
		...HEADING_LEVELS.map( ( level ) => ( {
			id: 'heading' + level,
			text: 'H' + level,
			/* translators: %d: heading level, from 2 to 6. */
			label: sprintf( __( 'Heading %d', 'quevedo' ), level ),
		} ) ),
		{ id: 'ul', label: __( 'Bulleted list', 'quevedo' ), icon: 'editor-ul' },
		{ id: 'ol', label: __( 'Numbered list', 'quevedo' ), icon: 'editor-ol' },
		{ id: 'quote', label: __( 'Quote', 'quevedo' ), icon: 'editor-quote' },
		{ id: 'code', label: __( 'Code', 'quevedo' ), icon: 'editor-code' },
	];

	function getElementId( block ) {
		switch ( block?.name ) {
			case 'core/paragraph':
				return 'paragraph';
			case 'core/heading':
				return 'heading' + block.attributes.level;
			case 'core/list':
				return block.attributes.ordered ? 'ol' : 'ul';
			case 'core/quote':
				return 'quote';
			case 'core/code':
				return 'code';
		}
		return '';
	}

	function getPlainText( content ) {
		return ( content instanceof RichTextData ? content : RichTextData.fromHTMLString( content || '' ) ).toPlainText();
	}

	// Converts any element to a list of paragraphs, the common ground between them.
	function toParagraphs( block ) {
		switch ( block.name ) {
			case 'core/paragraph':
			case 'core/heading':
				// Always a new block: reusing one inside its own replacement would nest it in itself.
				return [ createBlock( 'core/paragraph', { content: block.attributes.content } ) ];
			case 'core/code':
				// A single paragraph with line breaks, so that changing it back gives the same code.
				return [
					createBlock( 'core/paragraph', {
						content: RichTextData.fromPlainText( getPlainText( block.attributes.content ) ),
					} ),
				];
			case 'core/list':
			case 'core/quote':
				return block.innerBlocks.flatMap( toParagraphs );
			case 'core/list-item':
				return [
					createBlock( 'core/paragraph', { content: block.attributes.content } ),
					...block.innerBlocks.flatMap( toParagraphs ),
				];
		}
		return [ block ];
	}

	function fromParagraphs( paragraphs, id ) {
		if ( id.startsWith( 'heading' ) ) {
			const level = Number( id.replace( 'heading', '' ) );
			return paragraphs.map( ( { attributes } ) =>
				createBlock( 'core/heading', { content: attributes.content, level } )
			);
		}
		switch ( id ) {
			case 'ul':
			case 'ol':
				return [
					createBlock(
						'core/list',
						{ ordered: 'ol' === id },
						paragraphs.map( ( { attributes } ) =>
							createBlock( 'core/list-item', { content: attributes.content } )
						)
					),
				];
			case 'quote':
				return [ createBlock( 'core/quote', {}, paragraphs ) ];
			case 'code':
				return [
					createBlock( 'core/code', {
						content: RichTextData.fromPlainText(
							paragraphs.map( ( { attributes } ) => getPlainText( attributes.content ) ).join( '\n' )
						),
					} ),
				];
		}
		return paragraphs;
	}

	function flatten( blocks ) {
		return blocks.flatMap( ( block ) => [ block, ...flatten( block.innerBlocks ) ] );
	}

	function hasText( block ) {
		return undefined !== block.attributes.content && 'core/missing' !== block.name;
	}

	function useElements() {
		const registry = useRegistry();
		const { replaceBlocks, selectionChange, updateBlockAttributes, multiSelect } = useDispatch( blockEditorStore );

		// The elements at the first level of the document that hold the selection.
		const rootIds = useSelect( ( select ) => {
			const { getSelectedBlockClientIds, getBlockRootClientId, getBlockHierarchyRootClientId } =
				select( blockEditorStore );
			const ids = getSelectedBlockClientIds().map( ( id ) =>
				getBlockRootClientId( id ) ? getBlockHierarchyRootClientId( id ) : id
			);
			return [ ...new Set( ids ) ].join();
		}, [] );
		const active = useSelect(
			( select ) => {
				const ids = rootIds ? rootIds.split( ',' ) : [];
				const elements = new Set( ids.map( ( id ) => getElementId( select( blockEditorStore ).getBlock( id ) ) ) );
				return 1 === elements.size ? [ ...elements ][ 0 ] : '';
			},
			[ rootIds ]
		);

		function setElement( id ) {
			const { getBlocksByClientId, getSelectionStart, getSelectionEnd } = registry.select( blockEditorStore );
			const ids = rootIds.split( ',' );
			const blocks = getBlocksByClientId( ids );
			const target = id === active ? 'paragraph' : id;

			if ( blocks.some( ( { name } ) => 'core/missing' === name ) ) {
				return;
			}
			// Switching between list types keeps nested items.
			if ( [ 'ul', 'ol' ].includes( target ) && blocks.every( ( { name } ) => 'core/list' === name ) ) {
				updateBlockAttributes( ids, { ordered: 'ol' === target } );
				return;
			}

			// Remember where the selection was, to restore it in the new elements.
			const textBlocks = flatten( blocks ).filter( hasText );
			const start = getSelectionStart();
			const end = getSelectionEnd();
			const startIndex = textBlocks.findIndex( ( { clientId } ) => clientId === start.clientId );
			const endIndex = textBlocks.findIndex( ( { clientId } ) => clientId === end.clientId );

			const newBlocks = fromParagraphs( blocks.flatMap( toParagraphs ), target );
			const newTextBlocks = flatten( newBlocks ).filter( hasText );

			registry.batch( () => {
				replaceBlocks( ids, newBlocks );
				if ( -1 === startIndex || -1 === endIndex ) {
					return;
				}
				if ( 'code' === target ) {
					// All the elements are now lines of the same text.
					const getOffset = ( index, offset ) =>
						textBlocks
							.slice( 0, index )
							.reduce( ( total, { attributes } ) => total + getPlainText( attributes.content ).length + 1, offset );
					const endOffset = end.offset ?? getPlainText( textBlocks[ endIndex ].attributes.content ).length;
					selectionChange(
						newBlocks[ 0 ].clientId,
						'content',
						getOffset( startIndex, start.offset ?? 0 ),
						getOffset( endIndex, endOffset )
					);
					return;
				}
				const newStart = newTextBlocks[ startIndex ].clientId;
				const newEnd = newTextBlocks[ endIndex ].clientId;
				if ( newStart === newEnd ) {
					selectionChange( newStart, 'content', start.offset ?? 0, end.offset ?? 0 );
				} else if ( undefined !== start.offset ) {
					selectionChange( {
						start: { clientId: newStart, attributeKey: 'content', offset: start.offset },
						end: { clientId: newEnd, attributeKey: 'content', offset: end.offset },
					} );
				} else {
					multiSelect( newBlocks[ 0 ].clientId, newBlocks[ newBlocks.length - 1 ].clientId );
				}
			} );
		}

		return { active, setElement, disabled: ! rootIds };
	}

	// The real buttons come from WordPress, and only exist while there is text selected.
	function FormatButton( { name, label, icon } ) {
		return el( Slot, { name: 'RichText.ToolbarControls.' + name }, ( fills ) =>
			fills.length ? fills : el( ToolbarButton, { label, icon: icon, disabled: true } )
		);
	}

	const Separator = () => el( 'span', { className: 'quevedo-writer__separator' } );

	// When the toolbar does not fit, the least used elements go to the menu first.
	const HIDE_ORDER = [ 'heading6', 'heading5', 'heading4', 'code', 'ol', 'quote', 'ul', 'heading3', 'heading2' ];
	const GAP = 4;
	const MENU_WIDTH = 32;

	// Returns the ids of the elements that do not fit in the available width.
	function useHiddenElements( containerRef, contentRef ) {
		const [ hidden, setHidden ] = useState( [] );

		useLayoutEffect( () => {
			// Everything is visible in the first render, so this is the full width.
			const fullWidth = contentRef.current.offsetWidth;
			const widths = {};
			contentRef.current.querySelectorAll( '[data-element]' ).forEach( ( button ) => {
				widths[ button.dataset.element ] = button.offsetWidth;
			} );

			const update = () => {
				const { paddingLeft, paddingRight } = window.getComputedStyle( containerRef.current );
				const available =
					containerRef.current.clientWidth - parseFloat( paddingLeft ) - parseFloat( paddingRight );
				const next = [];
				let width = fullWidth;
				for ( const id of HIDE_ORDER ) {
					if ( width <= available ) {
						break;
					}
					if ( ! next.length ) {
						width += MENU_WIDTH + GAP;
					}
					width -= widths[ id ] + GAP;
					next.push( id );
				}
				setHidden( ( current ) => ( current.join() === next.join() ? current : next ) );
			};
			update();
			const observer = new window.ResizeObserver( update );
			observer.observe( containerRef.current );
			return () => observer.disconnect();
		}, [] );

		return hidden;
	}

	// Selects the whole text as if it were a single one, so that it can get a format,
	// be replaced or be deleted.
	function selectAllText( registry, canSelectAcross ) {
		const { getBlocks, getBlockRootClientId } = registry.select( blockEditorStore );
		const { multiSelect, selectionChange } = registry.dispatch( blockEditorStore );
		const blocks = getBlocks();
		const textBlocks = flatten( blocks ).filter( hasText );
		const first = textBlocks[ 0 ];
		const last = textBlocks[ textBlocks.length - 1 ];
		// WordPress cannot select from the text of a list to the text outside it: select
		// the whole elements.
		if (
			! first ||
			( first !== last && ! canSelectAcross ) ||
			getBlockRootClientId( first.clientId ) !== getBlockRootClientId( last.clientId ) ||
			blocks.some( ( { name } ) => 'core/missing' === name )
		) {
			multiSelect( blocks[ 0 ].clientId, blocks[ blocks.length - 1 ].clientId );
			return;
		}
		const length = getPlainText( last.attributes.content ).length;
		if ( first === last ) {
			selectionChange( first.clientId, 'content', 0, length );
			return;
		}
		selectionChange( {
			start: { clientId: first.clientId, attributeKey: 'content', offset: 0 },
			end: { clientId: last.clientId, attributeKey: 'content', offset: length },
		} );
	}

	// Moves the focus back to the text, with the cursor in the given position.
	function focusSelection( start, end ) {
		const canvas = document.querySelector( 'iframe[name="editor-canvas"]' );
		canvas.focus();
		if ( start.clientId !== end.clientId || undefined === start.offset ) {
			return;
		}
		const element = canvas.contentDocument.querySelector( `[data-block="${ start.clientId }"]` );
		const text = element?.matches( '[contenteditable="true"]' )
			? element
			: element?.querySelector( '[contenteditable="true"]' );
		text?.focus();
		// Focusing moves the cursor to the start: put it back once that has happened.
		setTimeout( () => {
			wp.data
				.dispatch( blockEditorStore )
				.selectionChange( start.clientId, start.attributeKey, start.offset, end.offset );
		}, 50 );
	}

	function ElementsToolbar() {
		const { active, setElement, disabled } = useElements();
		const containerRef = useRef();
		const contentRef = useRef();
		const hidden = useHiddenElements( containerRef, contentRef );

		return el(
			'div',
			{ className: 'quevedo-writer__tools', ref: containerRef },
			el(
				'div',
				{ className: 'quevedo-writer__group', ref: contentRef },
				ELEMENTS.filter( ( { id } ) => ! hidden.includes( id ) ).map( ( { id, label, icon, text } ) =>
					el(
						Button,
						{
							key: id,
							'data-element': id,
							size: 'compact',
							icon,
							label,
							showTooltip: !! ( icon || text ),
							isPressed: id === active,
							disabled,
							accessibleWhenDisabled: true,
							// Keep the cursor in the text.
							onMouseDown: ( event ) => event.preventDefault(),
							onClick: () => setElement( id ),
						},
						icon ? undefined : text || label
					)
				),
				el( Separator ),
				el( FormatButton, { name: 'bold', label: __( 'Bold', 'quevedo' ), icon: 'editor-bold' } ),
				el( FormatButton, { name: 'italic', label: __( 'Italic', 'quevedo' ), icon: 'editor-italic' } ),
				el( FormatButton, { name: 'link', label: __( 'Link', 'quevedo' ), icon: 'admin-links' } ),
				hidden.length > 0 &&
					el( DropdownMenu, {
						icon: 'ellipsis',
						label: __( 'More elements', 'quevedo' ),
						popoverProps: { placement: 'bottom-end', className: 'quevedo-writer__more' },
						toggleProps: { size: 'compact', isPressed: hidden.includes( active ), disabled },
						controls: ELEMENTS.filter( ( { id } ) => hidden.includes( id ) ).map( ( { id, label } ) => ( {
							title: label,
							isActive: id === active,
							role: 'menuitemradio',
							onClick: () => {
								setElement( id );
								// Go back to the text once the menu has closed. The position has to be
								// read now, because the editor moves the cursor to the start later.
								const { getSelectionStart, getSelectionEnd } = wp.data.select( blockEditorStore );
								setTimeout( focusSelection, 50, getSelectionStart(), getSelectionEnd() );
							},
						} ) ),
					} )
			)
		);
	}

	/* Saving. */

	// Tells the server that the text comes from the writer, which cannot change it after the writing stage.
	// It also says which version of the text the changes were made on.
	let isOverwriting = false;
	wp.apiFetch.use( ( options, next ) => {
		// Revisions are safe to keep at any moment.
		if ( options.path?.includes( '/autosaves' ) ) {
			return next( options );
		}
		const headers = { ...options.headers, 'X-Quevedo-Writer': '1' };
		const version = getSavedVersion();
		if ( version && ! isOverwriting ) {
			headers[ 'X-Quevedo-Version' ] = version;
		}
		return next( { ...options, headers } );
	} );

	function getSavedVersion() {
		return wp.data.select( coreStore ).getRawEntityRecord( 'postType', 'post', POST_ID )?.quevedo_version;
	}

	function getContent( record ) {
		const content = 'function' === typeof record.content ? record.content( record ) : record.content;
		return content?.trim() || '';
	}

	function isEmptyRecord( record ) {
		return ! record.title?.trim() && ! getContent( record );
	}

	// Keeps the text locked while it is open, as the block editor does, and returns
	// the name of the person who takes it over.
	function useLock() {
		const [ otherWriter, setOtherWriter ] = useState( '' );

		useEffect( () => {
			let lock = config.lock;
			const $document = window.jQuery( document );
			const onSend = ( event, data ) => {
				data[ 'wp-refresh-post-lock' ] = { lock, post_id: POST_ID };
			};
			const onTick = ( event, data ) => {
				const received = data[ 'wp-refresh-post-lock' ];
				if ( received?.lock_error ) {
					setOtherWriter( received.lock_error.name );
				} else if ( received?.new_lock ) {
					lock = received.new_lock;
				}
			};
			// Other people can open the text as soon as this window closes.
			const release = () => {
				const data = new window.FormData();
				data.append( 'action', 'wp-remove-post-lock' );
				data.append( '_wpnonce', config.lockNonce );
				data.append( 'post_ID', POST_ID );
				data.append( 'active_post_lock', lock );
				window.navigator.sendBeacon( config.ajaxUrl, data );
			};
			$document.on( 'heartbeat-send.quevedo', onSend ).on( 'heartbeat-tick.quevedo', onTick );
			window.addEventListener( 'pagehide', release );
			wp.heartbeat.interval( 10 );
			return () => {
				$document.off( '.quevedo' );
				window.removeEventListener( 'pagehide', release );
			};
		}, [] );

		return [ otherWriter, setOtherWriter ];
	}

	function useSaving() {
		const [ otherWriter, setOtherWriter ] = useLock();
		// What happened to the last changes when somebody took over: '', 'saving', 'kept' or 'failed'.
		const [ lastChanges, setLastChanges ] = useState( '' );
		const [ hasChanged, setHasChanged ] = useState( false );
		// The last text sent without getting an answer: the server may have saved it.
		const unanswered = useRef( null );
		const isLeaving = useRef( false );
		const isPaused = !! otherWriter || hasChanged;
		const registry = useRegistry();
		const { saveEditedEntityRecord, editEntityRecord, receiveEntityRecords } = useDispatch( coreStore );
		const [ hasSaved, setHasSaved ] = useState( ! config.isNew );
		const failures = useRef( 0 );
		const retryAt = useRef( 0 );
		const { edits, hasEdits, isEmpty, isSameText, isSaving, error } = useSelect( ( select ) => {
			const core = select( coreStore );
			const edited = core.getEditedEntityRecord( 'postType', 'post', POST_ID );
			const saved = core.getRawEntityRecord( 'postType', 'post', POST_ID );
			return {
				edits: core.getEntityRecordEdits( 'postType', 'post', POST_ID ),
				hasEdits: core.hasEditsForEntityRecord( 'postType', 'post', POST_ID ),
				isEmpty: isEmptyRecord( edited ),
				isSameText: edited.title === saved.title && getContent( edited ) === getContent( saved ),
				isSaving: core.isSavingEntityRecord( 'postType', 'post', POST_ID ),
				error: core.getLastEntitySaveError( 'postType', 'post', POST_ID ),
			};
		}, [] );
		// A new text does not exist until something is written in it.
		const isUntouched = ! hasSaved && isEmpty;
		// The empty paragraph to start writing in is not a change.
		const isDirty = hasEdits && ! isUntouched && ! isSameText;

		async function save() {
			const core = registry.select( coreStore );
			if ( isPaused ) {
				return false;
			}
			if ( ! hasSaved && isEmptyRecord( core.getEditedEntityRecord( 'postType', 'post', POST_ID ) ) ) {
				return false;
			}
			editEntityRecord( 'postType', 'post', POST_ID, { status: config.status }, { undoIgnore: true } );
			if ( ! core.hasEditsForEntityRecord( 'postType', 'post', POST_ID ) ) {
				return true;
			}
			const record = core.getEditedEntityRecord( 'postType', 'post', POST_ID );
			const sent = { title: record.title, content: getContent( record ) };
			const saved = await saveEditedEntityRecord( 'postType', 'post', POST_ID );
			if ( saved ) {
				unanswered.current = null;
				failures.current = 0;
				retryAt.current = 0;
				setHasSaved( true );
				// Reloading the page opens the same text.
				window.history.replaceState( null, '', config.writerUrl );
			} else {
				if ( ! core.getLastEntitySaveError( 'postType', 'post', POST_ID )?.code?.startsWith( 'quevedo_' ) ) {
					unanswered.current = sent;
				}
				// Wait longer after each failure.
				failures.current++;
				retryAt.current = Date.now() + Math.min( SAVE_DELAY * 2 ** failures.current, MAX_RETRY_DELAY );
			}
			return !! saved;
		}

		// Save when the writer stops typing for a moment.
		useEffect( () => {
			if ( ! isDirty || isSaving || isPaused ) {
				return;
			}
			const timer = setTimeout( save, Math.max( SAVE_DELAY, retryAt.current - Date.now() ) );
			// Do not wait when the connection comes back.
			window.addEventListener( 'online', save );
			return () => {
				clearTimeout( timer );
				window.removeEventListener( 'online', save );
			};
		}, [ edits, isDirty, isSaving, isPaused ] );

		// The server also refuses to save when somebody else has the text.
		useEffect( () => {
			if ( 'quevedo_locked' === error?.code ) {
				setOtherWriter( error.data.name );
			} else if ( 'quevedo_changed' === error?.code ) {
				checkChange();
			}
		}, [ error ] );

		// Tells a change made somewhere else from one of our own whose answer got lost.
		async function checkChange() {
			const latest = await wp.apiFetch( { path: `/wp/v2/posts/${ POST_ID }?context=edit` } ).catch( () => null );
			if ( ! latest ) {
				// No connection: the next attempt to save will bring us here again.
				return;
			}
			const own = unanswered.current;
			if ( own && own.title === latest.title.raw && own.content === latest.content.raw.trim() ) {
				unanswered.current = null;
				retryAt.current = 0;
				receiveEntityRecords( 'postType', 'post', latest );
				return;
			}
			setHasChanged( true );
		}

		// Without changes here, just load the latest version.
		const canReload = useRef( false );
		canReload.current = ! isPaused && ! isDirty && ! isUntouched;
		useEffect( () => {
			let asked = '';
			const $document = window.jQuery( document );
			$document.on( 'heartbeat-send.quevedo-version', ( event, data ) => {
				asked = getSavedVersion();
				data[ 'quevedo-version' ] = POST_ID;
			} );
			$document.on( 'heartbeat-tick.quevedo-version', ( event, data ) => {
				const latest = data[ 'quevedo-version' ];
				const isStillSaving = registry.select( coreStore ).isSavingEntityRecord( 'postType', 'post', POST_ID );
				// If something was saved from here in the meantime, the answer is out of date.
				if ( ! latest || isStillSaving || ! asked || asked !== getSavedVersion() || latest === asked ) {
					return;
				}
				if ( canReload.current ) {
					window.location.reload();
				}
			} );
			return () => $document.off( '.quevedo-version' );
		}, [] );

		function keepRevision() {
			const record = registry.select( coreStore ).getEditedEntityRecord( 'postType', 'post', POST_ID );
			return wp.apiFetch( {
				path: `/wp/v2/posts/${ POST_ID }/autosaves`,
				method: 'POST',
				data: { title: record.title, content: getContent( record ) },
			} );
		}

		async function loadLatest() {
			try {
				await keepRevision();
				isLeaving.current = true;
			} catch ( e ) {
				// The browser will warn that there are unsaved changes.
			}
			window.location.reload();
		}

		async function keepThis() {
			isOverwriting = true;
			editEntityRecord( 'postType', 'post', POST_ID, { status: config.status }, { undoIgnore: true } );
			await saveEditedEntityRecord( 'postType', 'post', POST_ID );
			isOverwriting = false;
			setHasChanged( false );
		}

		// Changes that did not get saved in time are kept as a revision.
		useEffect( () => {
			if ( ! otherWriter || ! isDirty || isSaving || lastChanges ) {
				return;
			}
			setLastChanges( 'saving' );
			keepRevision().then(
				() => setLastChanges( 'kept' ),
				() => setLastChanges( 'failed' )
			);
		}, [ otherWriter, isDirty, isSaving ] );

		useEffect( () => {
			const warn = ( event ) => {
				if ( isDirty && 'kept' !== lastChanges && ! isLeaving.current ) {
					event.preventDefault();
				}
			};
			window.addEventListener( 'beforeunload', warn );
			return () => window.removeEventListener( 'beforeunload', warn );
		}, [ isDirty, lastChanges ] );

		const isFailing = !! error && isDirty && ! isSaving;
		let status = '';
		if ( isPaused ) {
			// The dialog says it all.
			status = '';
		} else if ( isSaving ) {
			status = __( 'Saving…', 'quevedo' );
		} else if ( isFailing && [ 'quevedo_not_in_writing', 'quevedo_ready' ].includes( error.code ) ) {
			status = error.message;
		} else if ( isFailing ) {
			status = __( 'Couldn’t save. Trying again…', 'quevedo' );
		} else if ( isDirty ) {
			status = __( 'Unsaved changes', 'quevedo' );
		} else if ( hasSaved ) {
			status = '✓ ' + __( 'Saved', 'quevedo' );
		} else if ( isUntouched ) {
			// There is no save button, so say it before anybody looks for one.
			status = __( 'Saves automatically as you write', 'quevedo' );
		}
		return { save, status, isFailing, isUntouched, otherWriter, lastChanges, hasChanged, loadLatest, keepThis };
	}

	/* Screen. */

	function Title( { onEnter } ) {
		const { clearSelectedBlock } = useDispatch( blockEditorStore );
		const [ title = '', setTitle ] = useEntityProp( 'postType', 'post', 'title', POST_ID );

		return el( 'textarea', {
			className: 'quevedo-title',
			'aria-label': __( 'Title', 'quevedo' ),
			placeholder: __( 'Title', 'quevedo' ),
			rows: 1,
			value: title,
			// The toolbar does not apply to the title.
			onFocus: () => clearSelectedBlock(),
			onChange: ( event ) => setTitle( event.target.value.replace( /\n/g, ' ' ) ),
			onKeyDown: ( event ) => {
				if ( 'Enter' === event.key ) {
					event.preventDefault();
					onEnter();
				}
			},
		} );
	}

	// A small window that cannot be closed without choosing something.
	function Dialog( { title, message, children } ) {
		const ref = useRef();
		useEffect( () => {
			ref.current.showModal();
			// It appears while writing: with the focus on a button, the next space would press it.
			ref.current.focus();
		}, [] );

		return el(
			'dialog',
			{
				ref,
				className: 'quevedo-dialog',
				tabIndex: -1,
				'aria-labelledby': 'quevedo-dialog-title',
				onCancel: ( event ) => event.preventDefault(),
			},
			el( 'h2', { id: 'quevedo-dialog-title' }, title ),
			el( 'p', null, message ),
			el( 'div', { className: 'quevedo-dialog__actions' }, children )
		);
	}

	function TakenOver( { otherWriter, lastChanges } ) {
		const messages = {
			saving: __( 'Saving…', 'quevedo' ),
			kept: __( 'Your latest changes aren’t in the text, but you can find them in its revisions.', 'quevedo' ),
			failed: __( 'Your latest changes couldn’t be saved. Copy them before you leave.', 'quevedo' ),
		};

		return el(
			Dialog,
			{
				/* translators: %s: name of the person who is writing in the text. */
				title: sprintf( __( '%s has taken over this text', 'quevedo' ), otherWriter ),
				message: messages[ lastChanges ] || __( 'Everything you’ve written is saved.', 'quevedo' ),
			},
			'failed' === lastChanges &&
				el(
					'button',
					{ className: 'button', onClick: ( event ) => event.target.closest( 'dialog' ).close() },
					__( 'View text', 'quevedo' )
				),
			el(
				'button',
				{
					className: 'button button-primary',
					disabled: 'saving' === lastChanges,
					onClick: () => {
						window.location.href = config.exitUrl;
					},
				},
				__( 'Back to the Writing Room', 'quevedo' )
			)
		);
	}

	function Changed( { onLoad, onKeep } ) {
		return el(
			Dialog,
			{
				title: __( 'This text was changed somewhere else', 'quevedo' ),
				message: __( 'It was changed in another window or on another device. The version you don’t choose will be saved as a revision.', 'quevedo' ),
			},
			el( 'button', { className: 'button', onClick: onKeep }, __( 'Keep this version', 'quevedo' ) ),
			el( 'button', { className: 'button button-primary', onClick: onLoad }, __( 'Load the latest version', 'quevedo' ) )
		);
	}

	function Writer() {
		const [ blocks, onInput, onChange ] = useEntityBlockEditor( 'postType', 'post', { id: POST_ID } );
		const [ environment, setEnvironment ] = useState( config.settings.theme );
		const [ imagePastes, setImagePastes ] = useState( 0 );
		const { undo, redo } = useDispatch( coreStore );
		const { hasUndo, hasRedo } = useSelect(
			( select ) => ( {
				hasUndo: select( coreStore ).hasUndo(),
				hasRedo: select( coreStore ).hasRedo(),
			} ),
			[]
		);
		const {
			save,
			status,
			isFailing,
			isUntouched,
			otherWriter,
			lastChanges,
			hasChanged,
			loadLatest,
			keepThis,
		} = useSaving();
		const settings = useRef( {
			hasFixedToolbar: true,
			bodyPlaceholder: '',
			__unstableResolvedAssets: config.assets,
		} );

		useEffect( () => {
			document.getElementById( 'quevedo-writer' ).dataset.environment = environment;
		}, [ environment ] );

		// Kept in the user's profile, to find it the same on any computer.
		const chooseEnvironment = ( id ) => {
			setEnvironment( id );
			wp.apiFetch( {
				path: '/wp/v2/users/me',
				method: 'POST',
				data: { meta: { quevedo_editor_settings: { ...config.settings, theme: id } } },
			} ).catch( () => {
				// The theme is already on the screen; only remembering it has failed.
			} );
		};

		// The canvas repeats its keyboard events here, outside the iframe.
		useEffect( () => {
			const onKeyDown = ( event ) => {
				if ( ! ( event.metaKey || event.ctrlKey ) || event.altKey ) {
					return;
				}
				const key = event.key.toLowerCase();
				if ( 'z' === key ) {
					event.preventDefault();
					( event.shiftKey ? redo : undo )();
				} else if ( 's' === key ) {
					event.preventDefault();
					save();
				}
			};
			document.addEventListener( 'keydown', onKeyDown );
			return () => document.removeEventListener( 'keydown', onKeyDown );
		}, [] );

		return el(
			'div',
			{ style: { display: 'contents' } },
			el(
				BlockEditorProvider,
				{ value: blocks, onInput, onChange, settings: settings.current, useSubRegistry: false },
				el(
					'div',
					{ className: 'quevedo-writer__bar' },
					el(
						'div',
						{ className: 'quevedo-writer__group' },
						el( Button, { size: 'compact', icon: 'arrow-left-alt', label: __( 'Back to the Writing Room', 'quevedo' ), onClick: async () => {
							await save();
							window.location.href = config.exitUrl;
						} } ),
						el( Button, { size: 'compact', icon: 'undo', label: __( 'Undo', 'quevedo' ), disabled: ! hasUndo, onClick: () => undo() } ),
						el( Button, { size: 'compact', icon: 'redo', label: __( 'Redo', 'quevedo' ), disabled: ! hasRedo, onClick: () => redo() } )
					),
					el( ElementsToolbar ),
					el(
						'div',
						{ className: 'quevedo-writer__group' },
						Object.entries( ENVIRONMENTS ).map( ( [ id, { label, paper, ink } ] ) =>
							el(
								Button,
								{
									key: id,
									size: 'small',
									className: 'quevedo-writer__environment',
									label,
									'aria-pressed': id === environment,
									onClick: () => chooseEnvironment( id ),
								},
								// Half paper, half ink.
								el( 'span', {
									className: 'quevedo-writer__swatch',
									style: { background: `linear-gradient( 135deg, ${ paper } 50%, ${ ink } 50% )` },
								} )
							)
						),
						el( Separator ),
						el(
							Button,
							{
								size: 'compact',
								variant: 'primary',
								disabled: isUntouched,
								accessibleWhenDisabled: true,
								onClick: async () => {
									if ( await save() ) {
										document.getElementById( 'quevedo-review' ).showModal();
									}
								},
							},
							config.canMove ? __( 'Move to editing', 'quevedo' ) : __( 'Ready for editing', 'quevedo' )
						)
					)
				),
				el( Canvas, {
					environment,
					isEmpty: 0 === blocks.length,
					onImages: () => setImagePastes( ( count ) => count + 1 ),
				} ),
				imagePastes > 0 &&
					el(
						'div',
						{ className: 'quevedo-writer__notice' },
						el(
							Snackbar,
							// A new key starts the time again. It goes away by itself.
							{ key: imagePastes, onRemove: () => setImagePastes( 0 ) },
							__( 'Images can’t be pasted here. You can add them later, in the block editor.', 'quevedo' )
						)
					),
				el(
					'div',
					{ className: 'quevedo-writer__status' + ( isFailing ? ' is-failing' : '' ), role: 'status' },
					status
				),
				el( Popover.Slot ),
				otherWriter && el( TakenOver, { otherWriter, lastChanges } ),
				hasChanged && ! otherWriter && el( Changed, { onLoad: loadLatest, onKeep: keepThis } )
			)
		);
	}

	// Scrolls the text so that the line with the cursor is not cut off.
	function revealCursor() {
		const canvas = document.querySelector( 'iframe[name="editor-canvas"]' );
		const element = canvas?.contentDocument?.activeElement;
		if ( ! element?.isContentEditable ) {
			return;
		}
		const margin = 16;
		const selection = canvas.contentWindow.getSelection();
		if ( ! selection.rangeCount || ! selection.isCollapsed ) {
			return;
		}
		let rect = selection.getRangeAt( 0 ).getBoundingClientRect();
		// An empty line has no position of its own: use its paragraph.
		if ( ! rect.height ) {
			const { anchorNode } = selection;
			const parent = anchorNode.closest ? anchorNode : anchorNode.parentElement;
			const line = parent.closest( '[data-block]' );
			if ( ! line ) {
				return;
			}
			rect = line.getBoundingClientRect();
		}
		const below = rect.bottom + margin - canvas.clientHeight;
		const above = rect.top - margin;
		if ( below > 0 ) {
			canvas.contentWindow.scrollBy( 0, below );
		} else if ( above < 0 ) {
			canvas.contentWindow.scrollBy( 0, above );
		}
	}

	function useVisibleCursor( ref ) {
		const cursor = useSelect( ( select ) => {
			const { clientId, offset } = select( blockEditorStore ).getSelectionStart();
			return clientId + ':' + offset;
		}, [] );

		useEffect( () => {
			const frame = window.requestAnimationFrame( revealCursor );
			return () => window.cancelAnimationFrame( frame );
		}, [ cursor ] );

		// The canvas gets shorter when the on-screen keyboard opens.
		useEffect( () => {
			const observer = new window.ResizeObserver( () => window.requestAnimationFrame( revealCursor ) );
			observer.observe( ref.current );
			return () => observer.disconnect();
		}, [] );
	}

	// Shows the editor instead of its shape, printed in writer.php.
	function removeSkeleton() {
		const skeleton = document.getElementById( 'quevedo-skeleton' );
		if ( ! skeleton ) {
			return;
		}
		// The second frame is the first one with the text already painted.
		window.requestAnimationFrame( () =>
			window.requestAnimationFrame( () => {
				skeleton.classList.add( 'is-done' );
				setTimeout( () => skeleton.remove(), 300 );
			} )
		);
	}

	// Changes what WordPress does with some keys and with what is pasted. It has to
	// be inside the canvas, which is a document of its own.
	function CanvasListeners( { onImages } ) {
		const ref = useRef();
		const registry = useRegistry();

		useEffect( () => window.quevedoPaste.listen( ref.current.ownerDocument, onImages ), [] );
		// The canvas is the last thing to load.
		useEffect( removeSkeleton, [] );

		useEffect( () => {
			const { ownerDocument } = ref.current;
			const onKeyDown = ( event ) => {
				const isShortcut = ( event.metaKey || event.ctrlKey ) && ! event.altKey && ! event.shiftKey;
				if ( 'Escape' === event.key ) {
					// It would select the whole block and stop the writing.
					event.stopPropagation();
				} else if ( isShortcut && 'a' === event.key.toLowerCase() && ! event.target.closest( 'textarea' ) ) {
					// WordPress selects only the paragraph the first time.
					event.preventDefault();
					event.stopPropagation();
					// Until WordPress 7.2, each element was a separate text for the browser,
					// and the keys came from it instead of from the whole canvas.
					selectAllText( registry, ! event.target.closest( '[data-block]' ) );
				} else if ( 1 === event.key.length && ! event.metaKey && ! event.ctrlKey ) {
					// Typing over whole elements replaces them, as with any other selection.
					const { getMultiSelectedBlockClientIds, getSelectionStart } = registry.select( blockEditorStore );
					const ids = getMultiSelectedBlockClientIds();
					if ( ids.length && undefined === getSelectionStart().offset ) {
						event.preventDefault();
						event.stopPropagation();
						const paragraph = createBlock( 'core/paragraph', { content: RichTextData.fromPlainText( event.key ) } );
						registry.dispatch( blockEditorStore ).replaceBlocks( ids, paragraph, 0, -1 );
					}
				}
			};
			ownerDocument.addEventListener( 'keydown', onKeyDown, true );
			return () => ownerDocument.removeEventListener( 'keydown', onKeyDown, true );
		}, [] );

		return el( 'span', { ref, hidden: true } );
	}

	function Canvas( { environment, isEmpty, onImages } ) {
		const ref = useRef();
		useVisibleCursor( ref );
		const registry = useRegistry();
		const { insertDefaultBlock, selectBlock } = useDispatch( blockEditorStore );

		// There is always a paragraph to write in, and a new text starts there.
		useEffect( () => {
			if ( isEmpty ) {
				insertDefaultBlock( undefined, undefined, 0 );
			}
		}, [ isEmpty ] );

		const focusText = () => {
			const [ first ] = registry.select( blockEditorStore ).getBlockOrder();
			selectBlock( first, 0 );
		};

		return el(
			'div',
			{ className: 'quevedo-writer__canvas', ref },
			el(
				BlockCanvas,
				{ height: '100%', styles: getCanvasStyles( ENVIRONMENTS[ environment ] ) },
				el( CanvasListeners, { onImages } ),
				el( Title, { onEnter: focusText } ),
				el( BlockList )
			)
		);
	}

	function App() {
		const { editEntityRecord } = useDispatch( coreStore );
		const isReady = useSelect(
			( select ) => !! select( coreStore ).getEditedEntityRecord( 'postType', 'post', POST_ID )?.id,
			[]
		);
		const [ isPrepared, setPrepared ] = useState( ! config.isNew );

		useEffect( () => {
			if ( isReady && ! isPrepared ) {
				// WordPress calls new posts "Auto Draft".
				editEntityRecord( 'postType', 'post', POST_ID, { title: '' }, { undoIgnore: true } );
				setPrepared( true );
			}
		}, [ isReady ] );

		return isReady && isPrepared ? el( SlotFillProvider, null, el( Writer ) ) : null;
	}

	// Some browsers (Safari on iPhone) open the on-screen keyboard over the page
	// without shrinking it: keep the writer in the part that stays visible.
	function fitToVisibleArea() {
		const viewport = window.visualViewport;
		if ( ! viewport ) {
			return;
		}
		const { style } = document.getElementById( 'quevedo-writer' );
		const update = () => {
			// Not while the user zooms in.
			if ( viewport.scale > 1.01 ) {
				return;
			}
			style.setProperty( '--quevedo-height', viewport.height + 'px' );
			style.setProperty( '--quevedo-top', viewport.offsetTop + 'px' );
		};
		update();
		viewport.addEventListener( 'resize', update );
		viewport.addEventListener( 'scroll', update );
	}

	registerElements();
	fitToVisibleArea();
	wp.element.createRoot( document.getElementById( 'quevedo-writer' ) ).render( el( App ) );
} )( window.wp, window.quevedoWriter );
