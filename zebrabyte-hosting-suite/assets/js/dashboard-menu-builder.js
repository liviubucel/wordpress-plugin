jQuery(function ($) {
  var menuBuilder = {
    init: function () {
      this.initSortable();
      this.initAddEndpoint();
      this.initDeleteEndpoint();
      this.initSaveMenu();
      this.initResetMenu();
      this.initModal();
      this.initMediaUploader();
    },

    getItemIndex: function ($item) {
      var $list = $('#zebrabyte-hs-menu-items');
      return $list.find('.zebrabyte-hs-menu-item').index($item);
    },

    reindexItems: function () {
      var $list = $('#zebrabyte-hs-menu-items');
      $list.find('.zebrabyte-hs-menu-item').each(function (idx) {
        var $item = $(this);
        $item.find('input, select').each(function () {
          var name = $(this).attr('name');
          if (name) {
            $(this).attr('name', name.replace(/menu_items\[\d+\]/, 'menu_items[' + idx + ']'));
          }
        });
      });
    },

    initSortable: function () {
      $('#zebrabyte-hs-menu-items').sortable({
        handle: '.zebrabyte-hs-menu-item-handle',
        axis: 'y',
        placeholder: 'zebrabyte-hs-menu-item-placeholder',
        update: function () {
          menuBuilder.reindexItems();
        }
      });
    },

    initAddEndpoint: function () {
      $('.zebrabyte-hs-add-endpoint-btn').on('click', function () {
        $('#zebrabyte-hs-add-endpoint-modal').show();
      });

      $('.zebrabyte-hs-add-endpoint-confirm').on('click', function () {
        var title = $('#zebrabyte-hs-new-endpoint-title').val().trim();
        var url = $('#zebrabyte-hs-new-endpoint-url').val().trim();
        var visibility = $('#zebrabyte-hs-new-endpoint-visibility').val();
        var icon = $('#zebrabyte-hs-new-endpoint-icon').val().trim();

        if (!title) {
          alert('Please enter a menu label.');
          return;
        }
        if (!url) {
          alert('Please enter a URL.');
          return;
        }

        var id = 'custom_' + Date.now();

        var template = $('#zebrabyte-hs-endpoint-template').html();
        var $list = $('#zebrabyte-hs-menu-items');
        var index = $list.find('.zebrabyte-hs-menu-item').length;

        var html = template
          .replace(/{id}/g, id)
          .replace(/{title}/g, title)
          .replace(/{url}/g, url)
          .replace(/{index}/g, index);

        var $el = $(html);
        $el.find('[name="menu_items[' + index + '][visibility]"]').val(visibility);
        if (icon) {
          $el.find('.zebrabyte-hs-menu-item-icon .dashicons').removeClass().addClass('dashicons ' + icon);
          $el.find('[name="menu_items[' + index + '][icon]"]').val(icon);
        }

        $list.append($el);

        menuBuilder.closeModal();
        menuBuilder.reindexItems();
      });
    },

    initDeleteEndpoint: function () {
      $('#zebrabyte-hs-menu-items').on('click', '.zebrabyte-hs-delete-endpoint-btn', function () {
        if (!confirm(zebrabyte_hsMenuBuilder.i18n.deleteConfirm)) {
          return;
        }
        $(this).closest('.zebrabyte-hs-menu-item').fadeOut(300, function () {
          $(this).remove();
          menuBuilder.reindexItems();
        });
      });
    },

    initSaveMenu: function () {
      $('#zebrabyte-hs-save-menu-btn').on('click', function () {
        var $btn = $(this);
        var $statusTop = $('.zebrabyte-hs-menu-save-status');
        var $statusBottom = $('.zebrabyte-hs-menu-save-status-bottom');

        $btn.prop('disabled', true).text(zebrabyte_hsMenuBuilder.i18n.saving);
        $statusTop.text(zebrabyte_hsMenuBuilder.i18n.saving).css('color', '#646970');
        $statusBottom.text(zebrabyte_hsMenuBuilder.i18n.saving).css('color', '#646970');

        var items = [];
        $('#zebrabyte-hs-menu-items').find('.zebrabyte-hs-menu-item').each(function () {
          var $item = $(this);
          var $inputs = $item.find('input, select');

          var data = {};
          $inputs.each(function () {
            var name = $(this).attr('name');
            if (!name) return;
            var key = name.match(/\[(\w+)\]$/);
            if (!key) return;
            var k = key[1];

            if ($(this).is(':checkbox')) {
              data[k] = $(this).is(':checked') ? '1' : '0';
            } else if ($(this).is(':radio')) {
              if ($(this).is(':checked')) data[k] = $(this).val();
            } else {
              data[k] = $(this).val();
            }
          });

          data.id = $item.data('id');

          if (data.enabled === undefined || data.enabled === '0') {
            var enabledInput = $item.find('[name$="[enabled]"]');
            data.enabled = enabledInput.is(':checked') ? '1' : '0';
          }

          items.push(data);
        });

        $.ajax({
          url: zebrabyte_hsMenuBuilder.ajaxUrl,
          type: 'POST',
          data: {
            action: 'zebrabyte_hs_save_menu_items',
            nonce: zebrabyte_hsMenuBuilder.nonce,
            menu_items: items
          },
          success: function (resp) {
            if (resp.success) {
              $statusTop.text(zebrabyte_hsMenuBuilder.i18n.saved).css('color', '#00a32a');
              $statusBottom.text(zebrabyte_hsMenuBuilder.i18n.saved).css('color', '#00a32a');
              setTimeout(function () {
                $statusTop.text('');
                $statusBottom.text('');
              }, 3000);
            } else {
              $statusTop.text(resp.data.message || zebrabyte_hsMenuBuilder.i18n.error).css('color', '#d63638');
              $statusBottom.text(resp.data.message || zebrabyte_hsMenuBuilder.i18n.error).css('color', '#d63638');
            }
          },
          error: function () {
            $statusTop.text(zebrabyte_hsMenuBuilder.i18n.error).css('color', '#d63638');
            $statusBottom.text(zebrabyte_hsMenuBuilder.i18n.error).css('color', '#d63638');
          },
          complete: function () {
            $btn.prop('disabled', false).text('Save Menu');
          }
        });
      });
    },

    initResetMenu: function () {
      $('.zebrabyte-hs-reset-menu-btn').on('click', function () {
        if (!confirm('Reset the dashboard menu to default? All custom endpoints will be lost.')) {
          return;
        }

        $.ajax({
          url: zebrabyte_hsMenuBuilder.ajaxUrl,
          type: 'POST',
          data: {
            action: 'zebrabyte_hs_get_default_menu',
            nonce: zebrabyte_hsMenuBuilder.nonce
          },
          success: function (resp) {
            if (resp.success) {
              location.reload();
            } else {
              alert(resp.data.message || 'Reset failed.');
            }
          },
          error: function () {
            alert('Reset request failed.');
          }
        });
      });
    },

    initModal: function () {
      $('.zebrabyte-hs-modal-close, .zebrabyte-hs-modal-close-btn, .zebrabyte-hs-modal-backdrop').on('click', function () {
        menuBuilder.closeModal();
      });
      $(document).on('keydown', function (e) {
        if (e.key === 'Escape') {
          menuBuilder.closeModal();
        }
      });
    },

    closeModal: function () {
      $('#zebrabyte-hs-add-endpoint-modal').hide();
      $('#zebrabyte-hs-new-endpoint-title').val('');
      $('#zebrabyte-hs-new-endpoint-url').val('');
      $('#zebrabyte-hs-new-endpoint-visibility').val('all');
      $('#zebrabyte-hs-new-endpoint-icon').val('');
    },

    initMediaUploader: function () {
      if (typeof wp !== 'undefined' && wp.media) {
        $('#zebrabyte-hs-upload-logo-btn').on('click', function (e) {
          e.preventDefault();
          var frame = wp.media({
            title: 'Select Logo',
            multiple: false,
            library: { type: 'image' }
          });
          frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#zebrabyte-hs-custom-logo-url').val(attachment.url);
            $('#zebrabyte-hs-logo-preview').attr('src', attachment.url).show();
          });
          frame.open();
        });

        $('#zebrabyte-hs-remove-logo-btn').on('click', function () {
          $('#zebrabyte-hs-custom-logo-url').val('');
          $('#zebrabyte-hs-logo-preview').hide();
        });
      }
    }
  };

  menuBuilder.init();
});
