( function ( $ ) {
	'use strict';

	var dialogCleanup = null;
	var lastFocusedElement = null;

	function getShell() {
		return $( '[data-mha-feedback-shell]' );
	}

	function getFeedScope( $source ) {
		var $origin = $source && $source.length ? $source : $( document );
		var $direct = $origin.closest( '[data-mha-feed]' );
		var $container;

		if ( $direct.length ) {
			return $direct.first();
		}

		$container = $origin.closest( '.mha-forum, .mha-forum-course-community, .mha-forum__community-view' );
		if ( $container.length ) {
			return $container.find( '[data-mha-feed]' ).first();
		}

		return $( '[data-mha-feed]' ).first();
	}

	function showToast( message, type ) {
		var $stack = $( '[data-mha-toast-stack]' );
		var $toast;

		if ( ! $stack.length || ! message ) {
			return;
		}

		$toast = $( '<div />', {
			class: 'mha-forum__toast' + ( type ? ' mha-forum__toast--' + type : '' ),
			text: message
		} );

		$stack.append( $toast );
		window.setTimeout( function () {
			$toast.fadeOut( 180, function () {
				$toast.remove();
			} );
		}, 3400 );
	}

	function closeDialog() {
		var $layer = $( '[data-mha-dialog-layer]' );

		if ( dialogCleanup ) {
			dialogCleanup();
			dialogCleanup = null;
		}

		$layer.prop( 'hidden', true );
		$layer.find( '[data-mha-dialog-body]' ).empty();

		if ( lastFocusedElement && typeof lastFocusedElement.focus === 'function' ) {
			lastFocusedElement.focus();
		}
		lastFocusedElement = null;
	}

	function openDialog( html, onMount ) {
		var $shell = getShell();
		var $layer = $shell.find( '[data-mha-dialog-layer]' );
		var $body = $layer.find( '[data-mha-dialog-body]' );
		var $dialog = $layer.find( '.mha-forum__dialog' );
		var $focusable;

		if ( ! $shell.length ) {
			return;
		}

		lastFocusedElement = document.activeElement;
		$shell.prop( 'hidden', false );
		$body.html( html );
		$layer.prop( 'hidden', false );
		$focusable = $dialog.find( 'button:not([disabled]), [href], input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])' ).filter( ':visible' );

		if ( $focusable.length ) {
			$focusable.first().trigger( 'focus' );
		}

		if ( typeof onMount === 'function' ) {
			dialogCleanup = onMount( $layer ) || null;
		}
	}

	function closeAllMenus() {
		$( '[data-mha-menu]' ).prop( 'hidden', true );
		$( '[data-mha-menu-toggle]' ).attr( 'aria-expanded', 'false' );
	}

	function getMenuItems( $menu ) {
		return $menu.find( '[role="menuitem"]' ).filter( ':visible' );
	}

	function focusMenuItem( $menu, index ) {
		var $items = getMenuItems( $menu );
		var targetIndex = index;

		if ( ! $items.length ) {
			return;
		}

		if ( targetIndex < 0 ) {
			targetIndex = $items.length - 1;
		}

		if ( targetIndex >= $items.length ) {
			targetIndex = 0;
		}

		$items.eq( targetIndex ).trigger( 'focus' );
	}

	function requestVote( $container, voteValue ) {
		return $.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_vote',
			nonce: MHAForum.nonce,
			object_type: $container.data( 'object-type' ),
			object_id: $container.data( 'object-id' ),
			vote_value: voteValue
		} );
	}

	function ensureLoggedIn() {
		if ( MHAForum.isLoggedIn ) {
			return true;
		}

		showToast( MHAForum.strings.loginRequired, 'error' );
		window.setTimeout( function () {
			if ( MHAForum.loginUrl ) {
				window.location.href = MHAForum.loginUrl;
			}
		}, 600 );
		return false;
	}

	function getFilterPayload( page, $scope ) {
		var $root = $scope && $scope.length ? $scope : $( document );
		var activeOrder = $root.find( '.mha-forum__tab.is-active' ).data( 'order' );
		var community = $root.find( '[data-community-filter]' ).val();
		var search = $root.find( '[data-mha-search] input[name="search"]' ).val();

		if ( ! activeOrder ) {
			activeOrder = $root.data( 'feed-order' ) || $( '.mha-forum__tab.is-active' ).data( 'order' ) || 'recent';
		}

		if ( ! community ) {
			community = $root.data( 'feed-community' ) || $( '[data-community-filter]' ).val() || '';
		}

		if ( ! search ) {
			search = $( '[data-mha-search] input[name="search"]' ).val() || '';
		}

		return {
			action: 'mha_forum_filter',
			nonce: MHAForum.nonce,
			order: activeOrder,
			community: community,
			search: search,
			page: page || 1
		};
	}

	function refreshFeed( $scope ) {
		var $feed = getFeedScope( $scope );

		if ( ! $feed.length ) {
			return;
		}

		$.post( MHAForum.ajaxUrl, getFilterPayload( 1, $feed ) )
			.done( function ( response ) {
				if ( response.success && response.data.html ) {
					$feed.html( response.data.html );
					return;
				}

				showToast( MHAForum.strings.feedError, 'error' );
			} )
			.fail( function () {
				showToast( MHAForum.strings.feedError, 'error' );
			} );
	}

	function openConfirmDialog( title, text, onConfirm ) {
		var html = [
			'<h3 id="mha-forum-dialog-title" class="mha-forum__dialog-title">' + title + '</h3>',
			'<p class="mha-forum__dialog-text">' + text + '</p>',
			'<div class="mha-forum__dialog-confirm">',
			'<div class="mha-forum__dialog-actions">',
			'<button type="button" class="mha-forum__button mha-forum__button--ghost" data-mha-dialog-close>' + MHAForum.strings.cancel + '</button>',
			'<button type="button" class="mha-forum__button" data-mha-dialog-confirm>' + MHAForum.strings.confirm + '</button>',
			'</div>',
			'</div>'
		].join( '' );

		openDialog( html, function ( $layer ) {
			var $confirm = $layer.find( '[data-mha-dialog-confirm]' );
			$confirm.on( 'click', function () {
				closeDialog();
				onConfirm();
			} );

			return function () {
				$confirm.off( 'click' );
			};
		} );
	}

	function openReportDialog( objectType, objectId, $button ) {
		var html = [
			'<h3 id="mha-forum-dialog-title" class="mha-forum__dialog-title">' + MHAForum.strings.reportSubmit + '</h3>',
			'<p class="mha-forum__dialog-text">' + MHAForum.strings.reportPrompt + '</p>',
			'<form class="mha-forum__dialog-form" data-mha-report-form>',
			'<input type="text" name="reason" required maxlength="120" placeholder="' + MHAForum.strings.reportPlaceholder + '">',
			'<textarea name="details" rows="4" placeholder="' + MHAForum.strings.reportDetailsPlaceholder + '"></textarea>',
			'<div class="mha-forum__dialog-actions">',
			'<button type="button" class="mha-forum__button mha-forum__button--ghost" data-mha-dialog-close>' + MHAForum.strings.cancel + '</button>',
			'<button type="submit" class="mha-forum__button">' + MHAForum.strings.reportSubmit + '</button>',
			'</div>',
			'</form>'
		].join( '' );

		openDialog( html, function ( $layer ) {
			var $form = $layer.find( '[data-mha-report-form]' );
			var $reason = $form.find( 'input[name="reason"]' );

			$form.on( 'submit', function ( event ) {
				event.preventDefault();

				$.post( MHAForum.ajaxUrl, {
					action: 'mha_forum_report',
					nonce: MHAForum.nonce,
					object_type: objectType,
					object_id: objectId,
					reason: $form.find( 'input[name="reason"]' ).val(),
					details: $form.find( 'textarea[name="details"]' ).val()
				} ).done( function ( response ) {
					if ( response.success ) {
						$button.text( MHAForum.strings.reportLabel );
						$button.prop( 'disabled', true ).addClass( 'is-done' );
						closeDialog();
						showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.reportSent, 'success' );
					} else {
						showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.reportError, 'error' );
					}
				} ).fail( function () {
					showToast( MHAForum.strings.reportError, 'error' );
				} );
			} );

			return function () {
				$form.off( 'submit' );
			};
		} );
	}

	$( document ).on( 'click', '[data-mha-dialog-close]', function () {
		closeDialog();
	} );

	$( document ).on( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			closeDialog();
			closeAllMenus();
		}
	} );

	$( document ).on( 'keydown', '[data-mha-dialog-layer]:not([hidden])', function ( event ) {
		var $layer = $( this );
		var $focusable = $layer.find( 'button:not([disabled]), [href], input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])' ).filter( ':visible' );
		var currentIndex;

		if ( event.key !== 'Tab' || $focusable.length < 2 ) {
			return;
		}

		currentIndex = $focusable.index( document.activeElement );

		if ( event.shiftKey && currentIndex <= 0 ) {
			event.preventDefault();
			$focusable.last().trigger( 'focus' );
			return;
		}

		if ( ! event.shiftKey && currentIndex === $focusable.length - 1 ) {
			event.preventDefault();
			$focusable.first().trigger( 'focus' );
		}
	} );

	$( document ).on( 'click', function ( event ) {
		if ( ! $( event.target ).closest( '.mha-forum__card-actions' ).length ) {
			closeAllMenus();
		}
	} );

	$( document ).on( 'click', '[data-mha-menu-toggle]', function ( event ) {
		var $button = $( this );
		var $menu = $button.siblings( '[data-mha-menu]' );
		var expanded = $button.attr( 'aria-expanded' ) === 'true';

		event.stopPropagation();
		closeAllMenus();

		if ( expanded ) {
			return;
		}

		$button.attr( 'aria-expanded', expanded ? 'false' : 'true' );
		$menu.prop( 'hidden', expanded );

		if ( ! expanded ) {
			focusMenuItem( $menu, 0 );
		}
	} );

	$( document ).on( 'keydown', '[data-mha-menu-toggle]', function ( event ) {
		var $button = $( this );
		var $menu = $button.siblings( '[data-mha-menu]' );

		if ( event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ' ) {
			event.preventDefault();
			closeAllMenus();
			$button.attr( 'aria-expanded', 'true' );
			$menu.prop( 'hidden', false );
			focusMenuItem( $menu, 0 );
		}
	} );

	$( document ).on( 'keydown', '[data-mha-menu]', function ( event ) {
		var $menu = $( this );
		var $items = getMenuItems( $menu );
		var currentIndex = $items.index( document.activeElement );

		if ( event.key === 'Escape' ) {
			event.preventDefault();
			closeAllMenus();
			$( '[aria-controls="' + $menu.attr( 'id' ) + '"]' ).trigger( 'focus' );
			return;
		}

		if ( event.key === 'ArrowDown' ) {
			event.preventDefault();
			focusMenuItem( $menu, currentIndex + 1 );
			return;
		}

		if ( event.key === 'ArrowUp' ) {
			event.preventDefault();
			focusMenuItem( $menu, currentIndex - 1 );
			return;
		}

		if ( event.key === 'Tab' ) {
			closeAllMenus();
		}
	} );

	$( document ).on( 'click', '[data-mha-votes] .mha-forum__vote-button', function () {
		var $button = $( this );
		var $container = $button.closest( '[data-mha-votes]' );
		var voteValue = parseInt( $button.data( 'vote' ), 10 );

		if ( ! ensureLoggedIn() ) {
			return;
		}

		requestVote( $container, voteValue )
			.done( function ( response ) {
				if ( ! response.success ) {
					showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.voteError, 'error' );
					return;
				}

				$container.find( '[data-score]' ).text( response.data.score );
				$container.find( '.mha-forum__vote-button' ).removeClass( 'is-active' );
				if ( response.data.current_vote ) {
					$container.find( '.mha-forum__vote-button[data-vote="' + response.data.current_vote + '"]' ).addClass( 'is-active' );
				}
			} )
			.fail( function () {
				showToast( MHAForum.strings.voteError, 'error' );
			} );
	} );

	$( document ).on( 'click', '.mha-forum__tab', function () {
		$( '.mha-forum__tab' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		refreshFeed( $( this ) );
	} );

	$( document ).on( 'change', '[data-community-filter]', function () {
		refreshFeed( $( this ) );
	} );
	$( document ).on( 'submit', '[data-mha-search]', function ( event ) {
		event.preventDefault();
		refreshFeed( $( this ) );
	} );

	$( document ).on( 'click', '.mha-forum__reply-toggle', function () {
		var $button = $( this );
		var parentId = $button.data( 'parent-id' );
		var postId = $button.data( 'post-id' );
		var $target = $( '[data-reply-target="' + parentId + '"]' );

		if ( ! ensureLoggedIn() ) {
			return;
		}

		$.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_comment_form',
			nonce: MHAForum.nonce,
			post_id: postId,
			parent_id: parentId
		} ).done( function ( response ) {
			if ( response.success ) {
				$target.html( response.data.html );
				$target.find( '#comment_parent' ).val( response.data.parent_id );
				return;
			}

			showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.replyError, 'error' );
		} ).fail( function () {
			showToast( MHAForum.strings.replyError, 'error' );
		} );
	} );

	$( document ).on( 'click', '.mha-forum__comment-edit', function () {
		var $comment = $( this ).closest( '.mha-forum__comment' );
		$comment.find( '[data-comment-editor]' ).prop( 'hidden', false );
		$comment.find( '[data-comment-editor] textarea' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '.mha-forum__comment-cancel', function () {
		$( this ).closest( '[data-comment-editor]' ).prop( 'hidden', true );
	} );

	$( document ).on( 'click', '.mha-forum__comment-save', function () {
		var $button = $( this );
		var commentId = $button.data( 'comment-id' );
		var $comment = $button.closest( '.mha-forum__comment' );
		var content = $comment.find( '[data-comment-editor] textarea' ).val();

		$.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_comment_update',
			nonce: MHAForum.nonce,
			comment_id: commentId,
			content: content
		} ).done( function ( response ) {
			if ( response.success ) {
				$comment.find( '[data-comment-content]' ).html( response.data.html );
				$comment.find( '[data-comment-editor]' ).prop( 'hidden', true );
				showToast( MHAForum.strings.commentUpdated, 'success' );
			} else {
				showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.commentError, 'error' );
			}
		} ).fail( function () {
			showToast( MHAForum.strings.commentError, 'error' );
		} );
	} );

	$( document ).on( 'click', '.mha-forum__comment-delete', function () {
		var $button = $( this );
		var commentId = $button.data( 'comment-id' );

		openConfirmDialog( 'Eliminar comentario', MHAForum.strings.deleteConfirm, function () {
			$.post( MHAForum.ajaxUrl, {
				action: 'mha_forum_comment_delete',
				nonce: MHAForum.nonce,
				comment_id: commentId
			} ).done( function ( response ) {
				if ( response.success ) {
					if ( response.data.soft_deleted && response.data.html ) {
						$( '#comment-' + response.data.comment_id ).replaceWith( response.data.html );
					} else {
						$( '#comment-' + response.data.comment_id ).remove();
					}
					showToast( MHAForum.strings.commentDeleted, 'success' );
				} else {
					showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.commentError, 'error' );
				}
			} ).fail( function () {
				showToast( MHAForum.strings.commentError, 'error' );
			} );
		} );
	} );

	$( document ).on( 'click', '.mha-forum__comment-restore', function () {
		var $button = $( this );
		var commentId = $button.data( 'comment-id' );

		$.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_comment_restore',
			nonce: MHAForum.nonce,
			comment_id: commentId
		} ).done( function ( response ) {
			if ( response.success && response.data.html ) {
				$( '#comment-' + response.data.comment_id ).replaceWith( response.data.html );
				showToast( MHAForum.strings.commentRestored, 'success' );
			} else {
				showToast( response.data && response.data.message ? response.data.message : MHAForum.strings.commentError, 'error' );
			}
		} ).fail( function () {
			showToast( MHAForum.strings.commentError, 'error' );
		} );
	} );

	$( document ).on( 'click', '[data-mha-report]', function () {
		var $button = $( this );

		if ( ! ensureLoggedIn() ) {
			return;
		}

		openReportDialog( $button.data( 'object-type' ), $button.data( 'object-id' ), $button );
	} );

	$( document ).on( 'click', '[data-mha-moderation] [data-flag]', function () {
		var $button = $( this );
		var $wrap = $button.closest( '[data-mha-moderation]' );
		var postId = $wrap.data( 'post-id' );
		var flag = $button.data( 'flag' );

		$.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_discussion_flag',
			nonce: MHAForum.nonce,
			post_id: postId,
			flag: flag
		} ).done( function ( response ) {
			if ( response.success ) {
				if ( flag === 'mha_pinned' ) {
					$button.text( response.data.value ? 'Desfijar' : 'Fijar' );
				}
				if ( flag === 'mha_locked' ) {
					$button.text( response.data.value ? 'Abrir' : 'Cerrar' );
				}
				showToast( MHAForum.strings.stateUpdated, 'success' );
				return;
			}

			showToast( MHAForum.strings.moderationError, 'error' );
		} ).fail( function () {
			showToast( MHAForum.strings.moderationError, 'error' );
		} );
	} );

	$( document ).on( 'click', '[data-mha-load-more]', function () {
		var $button = $( this );
		var nextPage = parseInt( $button.data( 'next-page' ), 10 ) || 2;
		var $feedRoot = $button.closest( '[data-mha-feed], [data-mha-feed-instance]' );
		var $feed = $feedRoot.find( '.mha-forum__discussion-stream' ).first();

		$.post( MHAForum.ajaxUrl, getFilterPayload( nextPage, $feedRoot ) )
			.done( function ( response ) {
				var $html;
				var $newStream;
				var $newMore;

				if ( ! response.success || ! response.data.html ) {
					showToast( MHAForum.strings.feedError, 'error' );
					return;
				}

				$html = $( '<div />' ).html( response.data.html );
				$newStream = $html.find( '.mha-forum__discussion-stream' ).first();
				$newMore = $html.find( '[data-mha-load-more]' );

				if ( ! $feed.length || ! $newStream.length ) {
					showToast( MHAForum.strings.feedError, 'error' );
					return;
				}

				$feed.append( $newStream.children() );

				if ( $newMore.length ) {
					$button.data( 'next-page', $newMore.data( 'next-page' ) );
				} else {
					$button.closest( '.mha-forum__feed-more' ).remove();
				}
			} )
			.fail( function () {
				showToast( MHAForum.strings.feedError, 'error' );
			} );
	} );

	$( document ).on( 'click', '[data-mha-moderation] [data-moderation-action]', function () {
		var $button = $( this );
		var $wrap = $button.closest( '[data-mha-moderation]' );
		var postId = $wrap.data( 'post-id' );
		var action = $button.data( 'moderation-action' );

		$.post( MHAForum.ajaxUrl, {
			action: 'mha_forum_discussion_moderate',
			nonce: MHAForum.nonce,
			post_id: postId,
			moderation_action: action
		} ).done( function ( response ) {
			if ( response.success ) {
				if ( action === 'remove' || action === 'restore' ) {
					window.location.reload();
					return;
				}
				$wrap.find( '[data-moderation-action]' ).remove();
				showToast( 'Acción aplicada.', 'success' );
				return;
			}

			showToast( MHAForum.strings.moderationError, 'error' );
		} ).fail( function () {
			showToast( MHAForum.strings.moderationError, 'error' );
		} );
	} );
}( jQuery ) );
