jQuery(document).ready(function($) {
    var currentCategory = '';
    var currentPage = 1;
    var totalPages = parseInt($('#blog-load-more').data('total')) || 1;

    function buildPostHTML(post) {
        var catBadge = post.category ? '<div class="absolute top-4 left-4"><span class="bg-primary text-white text-[10px] font-black px-3 py-1.5 rounded uppercase tracking-widest">' + post.category + '</span></div>' : '';
        var thumbHTML = post.thumbnail ?
            '<img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" src="' + post.thumbnail + '" alt="' + post.title + '">' :
            '<div class="w-full h-full flex items-center justify-center"><svg class="text-5xl text-slate-300" xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 -960 960 960" width="1em"><path fill="currentColor" d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H200Zm0-80h560v-560H200v560Zm40-80h480L570-480 450-320l-90-120-120 160Zm-40 80v-560 560Z"/></svg></div>';

        return '<article class="group">' +
            '<a href="' + post.permalink + '" class="block">' +
            '<div class="aspect-[4/5] overflow-hidden rounded-xl mb-4 relative bg-slate-100 dark:bg-slate-800">' +
            thumbHTML + catBadge +
            '</div>' +
            '<div class="space-y-2">' +
            '<span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">' + post.date + '</span>' +
            '<h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white group-hover:text-primary transition-colors leading-tight">' + post.title + '</h2>' +
            '<p class="text-sm text-slate-500 dark:text-slate-400 font-light line-clamp-2 leading-relaxed">' + post.excerpt + '</p>' +
            '</div>' +
            '</a>' +
            '</article>';
    }

    function updateHero(hero) {
        if (!hero) return;
        
        var heroLink = $('#blog-hero-section').find('a.inline-block');
        if (heroLink.length) {
            heroLink.attr('href', hero.permalink);
        }
        
        var heroTitle = $('#blog-hero-section').find('h1.text-3xl');
        if (heroTitle.length) {
            heroTitle.text(hero.title);
        }
        
        var heroExcerpt = $('#blog-hero-section').find('p.font-light');
        if (heroExcerpt.length) {
            heroExcerpt.text(hero.excerpt);
        }
        
        var heroImg = $('#blog-hero-section').find('img.absolute');
        if (hero.thumbnail && heroImg.length) {
            heroImg.attr('src', hero.thumbnail).attr('alt', hero.title);
        } else if (!hero.thumbnail && heroImg.length) {
            heroImg.replaceWith('<div class="absolute inset-0 w-full h-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center"><svg class="text-6xl text-slate-400" xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 -960 960 960" width="1em"><path fill="currentColor" d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H200Zm0-80h560v-560H200v560Zm40-80h480L570-480 450-320l-90-120-120 160Zm-40 80v-560 560Z"/></svg></div>');
        }
    }

    function loadBlog(category, page, append) {
        page = page || 1;
        append = append || false;

        if (append) {
            $('#blog-loader').removeClass('hidden');
            $('#blog-load-more').addClass('opacity-75').attr('disabled', 'disabled');
        } else {
            $('#blog-grid-container, #blog-hero-section').addClass('blog-loading');
        }

        $.ajax({
            url: wtBlogData.ajax_url,
            type: 'POST',
            data: {
                action: 'get_blog_posts',
                nonce: wtBlogData.nonce,
                category: category,
                paged: page,
                exclude: 0,
                show_hero: !append // Only show hero if not appending
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    totalPages = data.total_pages;

                    if (!append && data.hero) {
                        $('#blog-hero-section').show();
                        updateHero(data.hero);
                    } else if (!append && !data.hero) {
                        $('#blog-hero-section').hide();
                    }

                    if (data.posts && data.posts.length > 0) {
                        var postsHTML = '';
                        $.each(data.posts, function(i, post) {
                            postsHTML += buildPostHTML(post);
                        });

                        if (append) {
                            $('#blog-grid').append(postsHTML);
                        } else {
                            var gridHTML = '<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-10" id="blog-grid">' + postsHTML + '</div>';
                            $('#blog-grid-container').html(gridHTML);
                        }

                        // Update Load More Button
                        currentPage = data.current_page;
                        if (currentPage < totalPages) {
                            if ($('#blog-load-more-container').length === 0) {
                                $('#blog-grid-container').after('<div class="mt-16 flex justify-center" id="blog-load-more-container"><button id="blog-load-more" class="bg-primary text-white font-black px-10 py-4 rounded-xl shadow-lg shadow-primary/20 hover:opacity-90 transition-all duration-300 uppercase tracking-widest text-xs flex items-center gap-3"><span>Cargar más artículos</span><svg class="text-sm animate-spin hidden" id="blog-loader" xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 -960 960 960" width="1em"><path fill="currentColor" d="M160-160v-80h110l-16-14q-52-46-73-105t-21-119q0-111 66.5-197.5T400-790v84q-72 26-116 88.5T240-478q0 45 17 87.5t53 78.5l10 10v-98h80v240H160Zm400-10v-84q72-26 116-88.5T720-482q0-45-17-87.5T650-648l-10-10v98h-80v-240h240v80H690l16 14q49 49 71.5 106.5T800-482q0 111-66.5 197.5T560-170Z"/></svg></button></div>');
                            }
                            $('#blog-load-more-container').show();
                            $('#blog-load-more').data('total', totalPages).data('page', currentPage);
                        } else {
                            $('#blog-load-more-container').hide();
                        }

                    } else if (!append) {
                        $('#blog-grid-container').html(
                            '<div class="text-center py-20"><svg class="text-6xl text-slate-300 mb-4" xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 -960 960 960" width="1em"><path fill="currentColor" d="M280-280h280v-80H280v80Zm0-160h400v-80H280v80Zm0-160h400v-80H280v80Zm-80 480q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H200Zm0-80h560v-560H200v560Zm0-560v560-560Z"/></svg><p class="text-lg text-slate-500">No hay entradas.</p></div>'
                        );
                        $('#blog-load-more-container').hide();
                    }
                } else {
                    if (!append) {
                        $('#blog-grid-container').html('<div class="text-center py-20"><p class="text-lg text-slate-500">Error al cargar artículos.</p></div>');
                    }
                }

                $('#blog-grid-container, #blog-hero-section').removeClass('blog-loading');
                $('#blog-loader').addClass('hidden');
                $('#blog-load-more').removeClass('opacity-75').removeAttr('disabled');
            },
            error: function() {
                $('#blog-grid-container, #blog-hero-section').removeClass('blog-loading');
                $('#blog-loader').addClass('hidden');
                $('#blog-load-more').removeClass('opacity-75').removeAttr('disabled');
            }
        });
    }

    $(document).on('click', '.blog-category-link', function(e) {
        e.preventDefault();

        var $link = $(this);
        var category = $link.data('category');

        $('.blog-category-link').removeClass('text-primary border-l-2 border-primary pl-3').addClass('text-slate-500 dark:text-slate-400');
        $link.removeClass('text-slate-500 dark:text-slate-400').addClass('text-primary border-l-2 border-primary pl-3');

        currentCategory = category;
        currentPage = 1;
        loadBlog(category, 1, false);
    });

    $(document).on('click', '#blog-load-more', function(e) {
        e.preventDefault();
        loadBlog(currentCategory, currentPage + 1, true);
    });
});