<?php
/**
 * The list of texts in the writing room, with the same table as the list of
 * posts. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The table of texts.
 */
class Texts_Table extends \WP_List_Table {

	const PER_PAGE = 20;

	/**
	 * Texts to show: "all", "mine", "ready" or "trash".
	 *
	 * @var string
	 */
	private $view;

	/**
	 * Sets the names of the table.
	 *
	 * @param string $view Texts to show.
	 */
	public function __construct( $view ) {
		$this->view = $view;
		parent::__construct(
			array(
				'singular' => 'quevedo-text',
				'plural'   => 'quevedo-texts',
			)
		);
	}

	/**
	 * Returns the columns.
	 */
	public function get_columns() {
		$columns = array(
			'cb'     => '<input type="checkbox">',
			'title'  => __( 'Title', 'quevedo' ),
			'author' => __( 'Author', 'quevedo' ),
			'words'  => __( 'Words', 'quevedo' ),
			'date'   => __( 'Date', 'quevedo' ),
		);
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			unset( $columns['author'] );
		}
		return $columns;
	}

	/**
	 * Returns the columns that can sort the list.
	 */
	protected function get_sortable_columns() {
		return array(
			'title' => array( 'title', false ),
			'date'  => array( 'date', true ),
		);
	}

	/**
	 * Returns the filters above the table.
	 */
	protected function get_views() {
		$labels = array(
			'all'   => __( 'All', 'quevedo' ),
			'mine'  => __( 'Mine', 'quevedo' ),
			'ready' => __( 'Ready for editing', 'quevedo' ),
			'trash' => __( 'Trash', 'quevedo' ),
		);
		$counts = array_map( __NAMESPACE__ . '\count_texts', array_combine( array_keys( $labels ), array_keys( $labels ) ) );
		// As in the list of posts, only if it is not the same as "All".
		if ( $counts['mine'] === $counts['all'] ) {
			$counts['mine'] = 0;
		}

		$links = array();
		foreach ( $labels as $view => $label ) {
			if ( ! $counts[ $view ] && 'all' !== $view && $this->view !== $view ) {
				continue;
			}
			$links[ $view ] = array(
				'url'     => esc_url( get_room_url( $view ) ),
				'label'   => sprintf( '%s <span class="count">(%s)</span>', esc_html( $label ), esc_html( number_format_i18n( $counts[ $view ] ) ) ),
				'current' => $this->view === $view,
			);
		}
		return $this->get_views_links( $links );
	}

	/**
	 * Returns the actions for several texts at once.
	 */
	protected function get_bulk_actions() {
		if ( 'trash' === $this->view ) {
			return array(
				'restore' => __( 'Restore', 'quevedo' ),
				'delete'  => __( 'Delete permanently', 'quevedo' ),
			);
		}
		return array( 'trash' => __( 'Move to Trash', 'quevedo' ) );
	}

	/**
	 * Loads the texts of the current page.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'title' );

		$args = array(
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $this->get_pagenum(),
			's'              => get_searched_text(),
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only sorts the list.
		if ( isset( $_GET['orderby'] ) ) {
			$orderby         = 'title' === $_GET['orderby'] ? 'title' : 'modified';
			$order           = isset( $_GET['order'] ) && 'asc' === $_GET['order'] ? 'ASC' : 'DESC';
			$args['orderby'] = array(
				$orderby => $order,
				'ID'     => $order,
			);
		}
		// phpcs:enable
		$query       = query_texts( $this->view, $args );
		$this->items = $query->posts;
		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => self::PER_PAGE,
			)
		);
	}

	/**
	 * Prints the message of an empty list.
	 */
	public function no_items() {
		esc_html_e( 'No texts found.', 'quevedo' );
	}

	/**
	 * Prints a row. WordPress marks with a class the ones that somebody else has open.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function single_row( $post ) {
		printf( '<tr%s>', get_other_writer( $post->ID ) ? ' class="wp-locked"' : '' );
		$this->single_row_columns( $post );
		echo '</tr>';
	}

	/**
	 * Prints the checkbox, or the padlock if somebody else has the text open.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function column_cb( $post ) {
		if ( ! current_user_can( 'delete_post', $post->ID ) ) {
			return;
		}
		$input_id = 'cb-select-' . $post->ID;
		?>
		<input id="<?php echo esc_attr( $input_id ); ?>" type="checkbox" name="texts[]" value="<?php echo esc_attr( $post->ID ); ?>">
		<label for="<?php echo esc_attr( $input_id ); ?>">
			<span class="screen-reader-text">
				<?php
				/* translators: %s: title of the text. */
				echo esc_html( sprintf( __( 'Select %s', 'quevedo' ), get_text_name( $post ) ) );
				?>
			</span>
		</label>
		<div class="locked-indicator"><span class="locked-indicator-icon" aria-hidden="true"></span></div>
		<?php
	}

	/**
	 * Prints the title, with who has the text open and whether it is ready.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function column_title( $post ) {
		$other_writer = get_other_writer( $post->ID );
		if ( $other_writer ) {
			printf(
				'<div class="locked-info"><span class="locked-avatar">%s</span> <span class="locked-text">%s</span></div>',
				get_avatar( wp_check_post_lock( $post->ID ), 18 ),
				/* translators: %s: name of the person who is writing in the text. */
				esc_html( sprintf( __( '%s is writing now', 'quevedo' ), $other_writer ) )
			);
		}

		$is_ready = '' !== get_ready_date( $post->ID );
		echo '<strong>';
		if ( 'trash' === $this->view ) {
			echo esc_html( get_text_name( $post ) );
		} else {
			printf(
				'<a class="row-title" href="%s"%s>%s</a>',
				esc_url( get_writer_url( $post->ID ) ),
				$is_ready && ! $other_writer ? get_dialog_attributes( 'resume', $post ) : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
				esc_html( get_text_name( $post ) )
			);
		}
		if ( $is_ready ) {
			echo ' &mdash; <span class="post-state">' . esc_html__( 'Ready for editing', 'quevedo' ) . '</span>';
		}
		echo '</strong>';
	}

	/**
	 * Prints the name of the author.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function column_author( $post ) {
		echo esc_html( get_the_author_meta( 'display_name', $post->post_author ) );
	}

	/**
	 * Prints the number of words.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function column_words( $post ) {
		$words = preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\p{M}\'’-]*/u', get_plain_text( $post ) );
		echo esc_html( number_format_i18n( $words ) );
	}

	/**
	 * Prints when the text was changed.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function column_date( $post ) {
		printf(
			'%s<br><span title="%s">%s</span>',
			esc_html__( 'Last changed', 'quevedo' ),
			esc_attr( get_the_modified_date( '', $post ) . ' ' . get_the_modified_time( '', $post ) ),
			/* translators: %s: time since the last change, like "5 minutes". */
			esc_html( sprintf( __( '%s ago', 'quevedo' ), human_time_diff( get_post_timestamp( $post, 'modified' ) ) ) )
		);
	}

	/**
	 * Returns the links that appear under the title.
	 *
	 * @param \WP_Post $post        Post.
	 * @param string   $column_name Current column.
	 * @param string   $primary     Main column.
	 */
	protected function handle_row_actions( $post, $column_name, $primary ) {
		if ( $column_name !== $primary ) {
			return '';
		}
		$link       = '<a href="%s"%s>%s</a>';
		$can_delete = current_user_can( 'delete_post', $post->ID );
		$actions    = array();

		if ( 'trash' === $this->view ) {
			if ( $can_delete ) {
				$actions['untrash'] = sprintf( $link, esc_url( get_text_action_url( 'quevedo_restore', $post->ID ) ), '', esc_html__( 'Restore', 'quevedo' ) );
				$actions['delete']  = sprintf( $link, esc_url( get_text_action_url( 'quevedo_delete', $post->ID ) ), ' class="submitdelete"', esc_html__( 'Delete permanently', 'quevedo' ) );
			}
			return $this->row_actions( $actions );
		}

		$is_ready  = '' !== get_ready_date( $post->ID );
		$is_locked = '' !== get_other_writer( $post->ID );
		$keep_url  = $is_ready ? get_text_action_url( 'quevedo_resume', $post->ID ) : get_writer_url( $post->ID );

		$actions['edit'] = sprintf( $link, esc_url( $keep_url ), '', esc_html__( 'Keep writing', 'quevedo' ) );
		if ( ! $is_ready || can_move_to_editing() ) {
			$actions['finish'] = sprintf(
				$link,
				esc_url( $is_locked ? get_locked_url( $post->ID ) : get_review_url( $post->ID ) ),
				$is_locked ? '' : get_dialog_attributes( 'review', $post ),
				can_move_to_editing() ? esc_html__( 'Move to editing', 'quevedo' ) : esc_html__( 'Ready for editing', 'quevedo' )
			);
		}
		if ( $can_delete && ! $is_locked ) {
			$actions['trash'] = sprintf( $link, esc_url( get_text_action_url( 'quevedo_trash', $post->ID ) ), ' class="submitdelete"', esc_html__( 'Trash', 'quevedo' ) );
		}
		return $this->row_actions( $actions );
	}
}
