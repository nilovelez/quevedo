/**
 * Prepares what is pasted in the writing editor, before WordPress turns it into
 * blocks: images are left out, tables become text and code keeps its lines.
 */
window.quevedoPaste = ( function () {
	const KNOWN_BLOCKS = [ 'paragraph', 'heading', 'list', 'list-item', 'quote', 'code' ];
	const TEXT_BLOCKS = 'address, article, blockquote, div, dl, h1, h2, h3, h4, h5, h6, li, ol, p, pre, section, ul';
	const CELL_SEPARATOR = ' | ';

	function unwrap( element ) {
		element.replaceWith( ...element.childNodes );
	}

	// Blocks copied from the block editor carry comments with their name. Without
	// them, WordPress reads the content as if it came from any other page.
	function removeUnknownBlocks( body ) {
		const comments = [];
		const walker = body.ownerDocument.createTreeWalker( body, window.NodeFilter.SHOW_COMMENT );
		while ( walker.nextNode() ) {
			if ( /^\s*\/?wp:/.test( walker.currentNode.data ) ) {
				comments.push( walker.currentNode );
			}
		}
		const isKnown = ( { data } ) => KNOWN_BLOCKS.includes( data.match( /wp:([\w/-]+)/ )?.[ 1 ] );
		if ( comments.every( isKnown ) ) {
			return false;
		}
		comments.forEach( ( comment ) => comment.remove() );
		return true;
	}

	// Returns how many images there were.
	function removeImages( body ) {
		let count = 0;
		body.querySelectorAll( 'img, svg' ).forEach( ( image ) => {
			// Some pages use images for the emoji.
			const alt = image.getAttribute( 'alt' ) || '';
			if ( /^\p{Extended_Pictographic}/u.test( alt ) ) {
				image.replaceWith( alt );
				return;
			}
			if ( 'IMG' === image.tagName ) {
				count++;
			}
			// With the links and paragraphs that only had the image.
			let empty = image;
			while (
				empty.parentElement !== body &&
				! [ 'TD', 'TH' ].includes( empty.parentElement.tagName ) &&
				'' === empty.parentElement.textContent.trim() &&
				1 === empty.parentElement.querySelectorAll( 'img, svg' ).length
			) {
				empty = empty.parentElement;
			}
			empty.remove();
		} );
		return count;
	}

	// The caption is text, so it stays.
	function unwrapFigures( body ) {
		const figures = body.querySelectorAll( 'figure' );
		figures.forEach( ( figure ) => {
			figure.querySelectorAll( 'figcaption' ).forEach( ( caption ) => {
				const paragraph = body.ownerDocument.createElement( 'p' );
				paragraph.append( ...caption.childNodes );
				caption.replaceWith( paragraph );
			} );
			unwrap( figure );
		} );
		return figures.length > 0;
	}

	function flattenTables( body ) {
		const createParagraph = () => body.ownerDocument.createElement( 'p' );
		// The last ones first, because a table can be inside another one.
		const tables = [ ...body.querySelectorAll( 'table' ) ].reverse();
		tables.forEach( ( table ) => {
			const rows = [ ...table.rows ].map( ( row ) => [ ...row.cells ] );
			const result = [];
			if ( table.caption ) {
				const caption = createParagraph();
				caption.append( ...table.caption.childNodes );
				result.push( caption );
			}
			// Tables with only one column are there for the design of the page.
			const isLayout = rows.every( ( cells ) => cells.length < 2 );
			rows.forEach( ( cells ) => {
				if ( ! cells.some( ( cell ) => cell.textContent.trim() ) ) {
					return;
				}
				if ( isLayout && cells[ 0 ].querySelector( TEXT_BLOCKS ) ) {
					result.push( ...cells[ 0 ].childNodes );
					return;
				}
				const paragraph = createParagraph();
				cells.forEach( ( cell, index ) => {
					// Only one line for each row.
					cell.querySelectorAll( 'br' ).forEach( ( lineBreak ) => lineBreak.replaceWith( ' ' ) );
					cell.querySelectorAll( TEXT_BLOCKS ).forEach( ( block ) => {
						if ( block.nextSibling ) {
							block.after( ' ' );
						}
						unwrap( block );
					} );
					paragraph.append( index ? CELL_SEPARATOR : '', ...cell.childNodes );
				} );
				result.push( paragraph );
			} );
			table.replaceWith( ...result );
		} );
		return tables.length > 0;
	}

	// WordPress only recognizes as code a "pre" with a "code" inside, without colors.
	function simplifyCode( body ) {
		const elements = body.querySelectorAll( 'pre' );
		elements.forEach( ( pre ) => {
			pre.querySelectorAll( 'br' ).forEach( ( lineBreak ) => lineBreak.replaceWith( '\n' ) );
			const code = body.ownerDocument.createElement( 'code' );
			code.textContent = pre.textContent.replace( /^\n+|\s+$/g, '' );
			const newPre = body.ownerDocument.createElement( 'pre' );
			newPre.append( code );
			pre.replaceWith( newPre );
		} );
		const inline = [ ...body.querySelectorAll( 'code' ) ].filter( ( code ) => ! code.closest( 'pre' ) );
		inline.forEach( unwrap );
		return elements.length + inline.length > 0;
	}

	function prepareHtml( html ) {
		const { body } = new window.DOMParser().parseFromString( html, 'text/html' );
		const images = removeImages( body );
		// All of them have to run, so no short circuit.
		const changes = [ removeUnknownBlocks, unwrapFigures, flattenTables, simplifyCode ].map( ( step ) => step( body ) );
		const hasChanged = images > 0 || changes.includes( true ) || /<(img|svg)\b/i.test( html );
		return { html: hasChanged ? body.innerHTML : html, isEmpty: ! body.textContent.trim(), hasImages: images > 0 };
	}

	// WordPress understands Markdown in plain text, with the same problems.
	function prepareMarkdown( text ) {
		let hasImages = false;
		const separator = /^ {0,3}\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)+\|?\s*$/;
		const toLine = ( row ) => row.trim().replace( /^\||\|$/g, '' ).split( '|' ).map( ( cell ) => cell.trim() ).join( CELL_SEPARATOR );

		// The odd parts are blocks of code.
		const parts = text.replace( /\r\n/g, '\n' ).split( /(^```[^\n]*\n[\s\S]*?^```[ \t]*$)/m );
		const result = parts.map( ( part, index ) => {
			if ( index % 2 ) {
				return part;
			}
			const lines = [];
			let isTable = false;
			part.split( '\n' ).forEach( ( line ) => {
				if ( separator.test( line ) && lines.length && lines[ lines.length - 1 ].includes( '|' ) ) {
					isTable = true;
					lines.push( toLine( lines.pop() ), '' );
				} else if ( isTable && line.includes( '|' ) ) {
					lines.push( toLine( line ), '' );
				} else {
					isTable = false;
					lines.push( line );
				}
			} );
			return lines
				.join( '\n' )
				.replace( /!\[[^\]\n]*\]\([^)\n]*\)/g, () => {
					hasImages = true;
					return '';
				} )
				// Code inside a sentence is just text, but its symbols are not Markdown.
				.replace( /(?<!`)`([^`\n]+)`(?!`)/g, ( match, code ) =>
					code.replace( /[\\*_{}[\]()#+\-.!~|]/g, '\\$&' ).replace( /</g, '&lt;' )
				);
		} );
		const prepared = result.join( '' );
		return { text: prepared, isEmpty: ! prepared.trim(), hasImages };
	}

	/**
	 * Listens to the pastes in a document.
	 *
	 * @param {Document} target   Document of the canvas.
	 * @param {Function} onImages Called when some image has been left out.
	 * @return {Function} Stops listening.
	 */
	function listen( target, onImages ) {
		let isOurs = false;

		const onPaste = ( event ) => {
			const data = event.clipboardData;
			// The title and the code only take plain text. Text copied here needs no changes.
			if ( isOurs || ! data || event.target.closest?.( 'textarea, pre' ) || 'true' === data.getData( 'rich-text' ) ) {
				return;
			}
			let text = data.getData( 'text/plain' );
			let html = data.getData( 'text/html' );
			if ( ! html && /<!--\s+wp:/.test( text ) ) {
				html = text;
			}

			let result;
			if ( html ) {
				result = prepareHtml( html );
			} else if ( text ) {
				result = prepareMarkdown( text );
			} else {
				// A screenshot, or an image copied from another program.
				const hasImages = [ ...data.files ].some( ( { type } ) => type.startsWith( 'image/' ) );
				result = { isEmpty: hasImages, hasImages };
			}
			if ( result.hasImages ) {
				onImages();
			}
			const isSame = html ? result.html === html : ! text || result.text === text;
			if ( isSame && ! result.hasImages ) {
				return;
			}

			event.preventDefault();
			event.stopImmediatePropagation();
			if ( result.isEmpty ) {
				return;
			}
			// Paste again, now with the content that we want.
			html = result.html || '';
			text = result.text || text;
			const { ClipboardEvent, DataTransfer } = target.defaultView;
			const clipboardData = new DataTransfer();
			clipboardData.setData( 'text/plain', text );
			if ( html ) {
				clipboardData.setData( 'text/html', html );
			}
			const newEvent = new ClipboardEvent( 'paste', { bubbles: true, cancelable: true, composed: true } );
			// Firefox does not take it as an option of the event.
			Object.defineProperty( newEvent, 'clipboardData', { value: clipboardData } );
			isOurs = true;
			event.target.dispatchEvent( newEvent );
			isOurs = false;
		};

		// Before the listeners of WordPress.
		target.addEventListener( 'paste', onPaste, true );
		return () => target.removeEventListener( 'paste', onPaste, true );
	}

	return { listen };
} )();
