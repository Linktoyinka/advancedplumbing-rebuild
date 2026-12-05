"""Turn the crawled advancedplumbingsf.com pages back into SiteOrigin Page Builder data.

Reads research/html/*.html and research/css/*.css, writes build/content/*.json:
  pages/<key>.json   one per page: title, slug, parent, seo, panels_data (or plain content)
  posts/<key>.json   one per blog post
  images.json        every image URL the content uses (original, full size)

Run: python -I tools/convert.py   (from the advancedplumbing folder)
"""
import glob
import html as htmlmod
import json
import os
import re
import sys
import uuid
from urllib.parse import urlparse

from bs4 import BeautifulSoup, NavigableString, Comment, Tag

# An empty tag such as <img> is falsy in bs4; treat every found tag as present.
Tag.__bool__ = lambda self: True

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
RES = os.path.join(ROOT, 'research')
OUT = os.path.join(ROOT, 'build', 'content')
SITE = 'https://advancedplumbingsf.com'

IMAGES = set()

# ---------------------------------------------------------------- helpers

def norm_img(url):
    """Map a resized/scaled upload URL to its original file URL."""
    if not url:
        return url
    url = url.strip().split('?')[0]
    if url.startswith('//'):
        url = 'https:' + url
    if '/wp-content/uploads/' not in url:
        return url
    url = re.sub(r'-\d+x\d+(\.(?:jpe?g|png|gif|webp))$', r'\1', url, flags=re.I)
    return url


def track(url):
    u = norm_img(url)
    if u and '/wp-content/uploads/' in u and re.search(r'\.(jpe?g|png|gif|webp|svg)$', u, re.I):
        IMAGES.add(u)
    return u


def img_token(url):
    """Placeholder the seed swaps for an attachment ID."""
    return '{{img:%s}}' % track(url)


def clean_text_html(node_html):
    """Tidy widget HTML: drop editor junk attributes, fix literal \\n leftovers, keep links."""
    s = BeautifulSoup(node_html, 'html.parser')
    for c in s.find_all(string=lambda t: isinstance(t, Comment)):
        c.extract()
    for t in s.find_all(True):
        for a in ('data-pm-slice', 'data-color', 'data-start', 'data-end', 'data-is-last-node',
                  'data-is-only-node', 'data-renderer-start-pos', 'data-mce-fragment', 'data-sourcepos'):
            if a in t.attrs:
                del t.attrs[a]
        if t.name == 'img':
            src = t.get('src')
            if src:
                t['src'] = '{{url:%s}}' % track(src)
            for a in ('srcset', 'sizes', 'loading', 'decoding', 'fetchpriority'):
                t.attrs.pop(a, None)
        if t.name == 'span' and not t.attrs:
            t.unwrap()
    out = str(s).replace('�', '’')
    out = re.sub(r'[ \t]*\n[ \t]*\n+', '\n', out)
    return re.sub(r'[\t ]{2,}', ' ', out).strip()


def internal(url):
    """Keep internal links root-relative so they work on any domain."""
    if url and url.startswith(SITE):
        p = url[len(SITE):]
        return p or '/'
    return url


def relink(html_s):
    return re.sub(r'href="https://advancedplumbingsf\.com(/[^"]*)?"',
                  lambda m: 'href="%s"' % (m.group(1) or '/'), html_s)


# ---------------------------------------------------------------- css

def parse_css(css):
    """Return list of (media, selectors[list], decls{prop:value})."""
    rules = []
    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    pos = 0
    while pos < len(css):
        m = re.compile(r'\s*(@media[^{]+|[^{}@]+)\{').match(css, pos)
        if not m:
            break
        head = m.group(1).strip()
        pos = m.end()
        if head.startswith('@media'):
            depth, start = 1, pos
            while depth and pos < len(css):
                if css[pos] == '{':
                    depth += 1
                elif css[pos] == '}':
                    depth -= 1
                pos += 1
            inner = css[start:pos - 1]
            for _, sels, decls in parse_css(inner):
                rules.append((head, sels, decls))
            continue
        end = css.find('}', pos)
        body = css[pos:end]
        pos = end + 1
        decls = {}
        for d in body.split(';'):
            if ':' in d:
                k, v = d.split(':', 1)
                decls[k.strip().lower()] = v.strip()
        sels = [s.strip() for s in head.split(',') if s.strip()]
        rules.append(('', sels, decls))
    return rules


def css_for(rules, selector_pred, media=''):
    out = {}
    for med, sels, decls in rules:
        if (media == '' and med) or (media and media not in med):
            continue
        if any(selector_pred(s) for s in sels):
            out.update(decls)
    return out


WIDGET_CSS = {}


def widget_css(cls):
    """Generated per-instance CSS for a so-widget-sow-* class."""
    if cls in WIDGET_CSS:
        return WIDGET_CSS[cls]
    name = cls.replace('so-widget-', '')
    path = os.path.join(RES, 'css', 'uploads__siteorigin-widgets__%s.css' % name)
    rules = parse_css(open(path, encoding='utf8').read()) if os.path.exists(path) else []
    WIDGET_CSS[cls] = rules
    return rules


def px(v):
    return v.strip() if v else ''


def four(v):
    """'20px' or '20px 10px' -> 'top right bottom left' as Page Builder stores it."""
    if not v:
        return ''
    parts = v.split()
    if len(parts) == 1:
        parts = parts * 4
    elif len(parts) == 2:
        parts = [parts[0], parts[1], parts[0], parts[1]]
    elif len(parts) == 3:
        parts = [parts[0], parts[1], parts[2], parts[1]]
    return ' '.join(parts[:4])


def border_parts(v):
    m = re.match(r'(\d+px)\s+(solid|dashed|dotted|double)\s+(#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))', v or '')
    return (m.group(1), m.group(3)) if m else (None, None)


def bg_url(v):
    m = re.search(r'url\(\s*["\']?([^"\')]+)', v or '')
    return m.group(1) if m else None


def style_from(decls, mobile, kind):
    """Map CSS declarations to Page Builder style fields; anything left goes to *_css."""
    st = {}
    extra = []
    for k, v in decls.items():
        if k == 'background-color':
            st['background'] = v
        elif k in ('background-image', 'background'):
            u = bg_url(v)
            if u:
                st['background_image_attachment'] = img_token(u)
                st['background_display'] = 'cover'
            elif k == 'background' and v.startswith('#'):
                st['background'] = v
        elif k == 'padding':
            st['padding'] = four(v)
        elif k == 'border':
            w, c = border_parts(v)
            if w:
                st['border_thickness'] = w
                st['border_color'] = c
        elif k == 'border-radius':
            st['border_radius'] = four(v)
        elif k in ('-webkit-align-items', 'align-items'):
            continue
        elif k in ('background-size', 'background-position', 'background-repeat'):
            if k == 'background-size' and v == 'contain':
                st['background_display'] = 'contain'
            continue
        elif k == 'margin' and kind == 'widget':
            st['margin'] = four(v)
        else:
            extra.append('%s: %s;' % (k, v))
    if mobile.get('padding'):
        st['mobile_padding'] = four(mobile['padding'])
    if extra:
        st[{'row': 'row_css', 'cell': 'cell_css', 'widget': 'widget_css'}[kind]] = '\n'.join(extra)
    # Dark rows and cells get the theme's dark style, so their text turns light.
    if kind in ('row', 'cell') and is_dark(st.get('background', '')):
        st['class'] = (st.get('class', '') + ' ap-dark').strip()
        st['background'] = '#1d2227'
    return st


def is_dark(c):
    """True for a colour dark enough that body text on it must be light."""
    c = (c or '').strip().lower()
    m = re.match(r'#([0-9a-f]{3}|[0-9a-f]{6})$', c)
    if m:
        h = m.group(1)
        if len(h) == 3:
            h = ''.join(x * 2 for x in h)
        rgb = [int(h[i:i + 2], 16) for i in (0, 2, 4)]
    else:
        m = re.match(r'rgba?\(([^)]*)\)', c)
        if not m:
            return False
        parts = [p.strip() for p in m.group(1).split(',')]
        if len(parts) == 4 and float(parts[3]) < 0.5:
            return False
        rgb = [float(p) for p in parts[:3]]
    return (0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]) < 90


# ---------------------------------------------------------------- widgets

def wid():
    return str(uuid.uuid4())


ICON_FAMILIES = {
    'sow-icon-genericons': 'genericons',
    'sow-icon-ionicons': 'ionicons',
    'sow-icon-materialicons': 'materialicons',
    'sow-icon-fontawesome': 'fontawesome',
}
ICON_NAMES = {
    ('genericons', ''): 'genericons-location',
    ('materialicons', ''): 'materialicons-sowm-regular-call',
    ('ionicons', ''): 'ionicons-clock',
    ('materialicons', ''): 'materialicons-sowm-regular-check',
    ('materialicons', ''): 'materialicons-sowm-regular-pin_drop',
    ('ionicons', ''): 'ionicons-android-arrow-dropright-circle',
}


def w_text(el):
    tw = el.select_one('.textwidget')
    title = el.select_one(':scope > .widget-title, :scope > .panel-widget-style > .widget-title')
    if tw is not None and tw.select_one('.gform_wrapper') is not None:
        # A [gravityform] shortcode rendered inside a Text widget: becomes the theme's contact form widget.
        return w_gform(el)
    return 'WP_Widget_Text', {
        'title': title.get_text(strip=True) if title else '',
        'text': relink(clean_text_html(tw.decode_contents() if tw else '')),
        'filter': True,
        'visual': True,
    }


def w_custom_html(el):
    tw = el.select_one('.custom-html-widget') or el
    if 'ti-widget' in str(tw):
        return 'AP_Google_Reviews_Widget', {'title': '', 'count': 6, '_sow_form_id': wid()}
    if 'hcp-button' in str(tw):
        return 'AP_Booking_Button_Widget', {'text': 'Book online', '_sow_form_id': wid()}
    return 'WP_Widget_Custom_HTML', {'title': '', 'content': relink(clean_text_html(tw.decode_contents()))}


def w_editor(el):
    box = el.select_one('.siteorigin-widget-tinymce') or el.select_one('.so-widget-sow-editor')
    title = el.select_one('.widget-title')
    if title:
        title.extract()
    return 'SiteOrigin_Widget_Editor_Widget', {
        'title': title.get_text(strip=True) if title else '',
        'text': relink(clean_text_html(box.decode_contents() if box else '')),
        'autop': True,
        '_sow_form_id': wid(),
    }


def sow_class(el, kind):
    box = el.select_one('[class*="so-widget-sow-%s-"]' % kind)
    if not box:
        return None, []
    cls = [c for c in box['class'] if c.startswith('so-widget-sow-%s-' % kind)][0]
    return box, widget_css(cls)


def w_headline(el):
    box, rules = sow_class(el, 'headline')
    cont = box.select_one('.sow-headline-container')
    h = cont.select_one('.sow-headline')
    sub = cont.select_one('.sow-sub-headline')
    deco = cont.select_one('.decoration')
    order = [c.get('class', [''])[0].replace('sow-', '').replace('-', '_') for c in cont.find_all(recursive=False)]
    order = ['headline' if o == 'headline' else 'sub_headline' if o == 'sub_headline' else 'divider' for o in order]
    for o in ('headline', 'divider', 'sub_headline'):
        if o not in order:
            order.append(o)

    def part(node, sel):
        if node is None:
            return {'text': '', 'tag': 'h3' if sel == 'sub' else 'h2'}
        css = css_for(rules, lambda s: s.endswith(node.name + ('.sow-headline' if sel == 'head' else '.sow-sub-headline')))
        mob = css_for(rules, lambda s: s.endswith(node.name + ('.sow-headline' if sel == 'head' else '.sow-sub-headline')), '780')
        a = node.find('a')
        text = relink(clean_text_html(a.decode_contents() if a else node.decode_contents()))
        if '<' not in text:
            text = htmlmod.unescape(text)
        d = {
            'text': text,
            'tag': node.name,
            'align': css.get('text-align', 'center'),
            'mobile_align': mob.get('text-align', ''),
            # Colour and size come from the theme so all headings match; editors can still set them per widget.
            'color': '',
            'font_size': '',
            'line_height': '',
            'margin': css.get('margin-bottom', '') or css.get('margin', ''),
            'new_window': bool(a and a.get('target') == '_blank'),
            'destination_url': internal(a['href']) if a and a.get('href') else '',
        }
        return d

    dcss = css_for(rules, lambda s: s.endswith('.decoration .decoration-inside'))
    dwrap = css_for(rules, lambda s: s.endswith('.sow-headline-container .decoration'))
    btop = dcss.get('border-top', '')
    m = re.match(r'(\d+)px\s+(\w+)\s+(#\w+)', btop)
    divider = {
        'style': (m.group(2) if m else 'solid') if deco else 'none',
        'color': m.group(3) if m else '#eeeeee',
        'thickness': int(m.group(1)) if m else 1,
        'align': dwrap.get('text-align', 'center'),
        'width': dcss.get('max-width', '80%'),
        'margin': dwrap.get('margin-top', ''),
    }
    return 'SiteOrigin_Widget_Headline_Widget', {
        'headline': part(h, 'head'),
        'sub_headline': part(sub, 'sub'),
        'divider': divider,
        'order': order,
        'fittext': False,
        '_sow_form_id': wid(),
    }


def w_image(el):
    box, rules = sow_class(el, 'image')
    img = box.select_one('img')
    a = box.select_one('a')
    title = box.select_one('.sow-image-title, .widget-title')
    wrap = css_for(rules, lambda s: s.endswith('.sow-image-container'))
    align = 'default'
    jc = wrap.get('justify-content', '')
    if jc in ('center', 'flex-start', 'flex-end'):
        align = {'center': 'center', 'flex-start': 'left', 'flex-end': 'right'}[jc]
    full = 'width: 100%' in str(rules) or ('width' in (css_for(rules, lambda s: s.endswith('.sow-image-container .so-widget-image'))).get('width', ''))
    return 'SiteOrigin_Widget_Image_Widget', {
        'image': img_token(img.get('src')) if img else '',
        'image_fallback': '',
        'size': 'full',
        'align': align,
        'title': title.get_text(strip=True) if title else '',
        'title_position': 'hidden',
        'alt': img.get('alt', '') if img else '',
        'url': internal(a['href']) if a and a.get('href') else '',
        'new_window': bool(a and a.get('target') == '_blank'),
        'bound': True,
        'full_width': bool(full),
        '_sow_form_id': wid(),
    }


def w_media_image(el):
    img = el.select_one('img')
    a = el.select_one('a')
    return 'SiteOrigin_Widget_Image_Widget', {
        'image': img_token(img.get('src')) if img else '',
        'size': 'full',
        'align': 'center',
        'alt': img.get('alt', '') if img else '',
        'url': internal(a['href']) if a and a.get('href') else '',
        'bound': True,
        'full_width': False,
        '_sow_form_id': wid(),
    }


def w_features(el):
    box, rules = sow_class(el, 'features')
    items = box.select('li.sow-features-feature')
    feats = []
    per_row = 3
    if items:
        m = re.search(r'width:\s*calc\((\d+(?:\.\d+)?)%', items[0].get('style', ''))
        if m:
            per_row = max(1, round(100 / float(m.group(1))))
    icon_size = '48px'
    title_tag = 'h5'
    for li in items:
        pos = 'top'
        for c in li.get('class', []):
            if c.startswith('sow-icon-container-position-'):
                pos = c.rsplit('-', 1)[1]
        cont = li.select_one('.sow-icon-container')
        f = {
            'container_color': '',
            'container_position': pos,
            'icon': '',
            'icon_color': '',
            'icon_image': '',
            'icon_image_size': 'full',
            'title': '',
            'text': '',
            'more_text': '',
            'more_url': '',
        }
        imgd = cont.select_one('.sow-icon-image') if cont else None
        span = cont.select_one('span[class^="sow-icon-"]') if cont else None
        if imgd:
            u = bg_url(imgd.get('style', ''))
            f['icon_image'] = img_token(u)
            m = re.search(r'font-size:\s*(\d+px)', imgd.get('style', ''))
            if m:
                icon_size = m.group(1)
        elif span:
            fam = ICON_FAMILIES.get(span['class'][0], '')
            f['icon'] = ICON_NAMES.get((fam, span.get('data-sow-icon', '')), '')
            m = re.search(r'font-size:\s*(\d+px)', span.get('style', ''))
            if m:
                icon_size = m.group(1)
            m = re.search(r'color:\s*(#[0-9a-fA-F]{3,8})', span.get('style', ''))
            if m:
                f['icon_color'] = m.group(1)
        t = li.select_one('.sow-features-feature-title')
        if t:
            title_tag = t.name
            a = t.find('a')
            f['title'] = (a or t).get_text(' ', strip=True)
            if a and a.get('href'):
                f['more_url'] = internal(a['href'])
        txt = li.select_one('.sow-features-feature-text')
        if txt:
            f['text'] = relink(clean_text_html(txt.decode_contents()))
        more = li.select_one('.sow-more-text a')
        if more:
            f['more_text'] = more.get_text(strip=True)
            f['more_url'] = internal(more.get('href', ''))
        feats.append(f)
    tcss = css_for(rules, lambda s: s.endswith('.sow-features-feature-title'))
    xcss = css_for(rules, lambda s: s.endswith('.sow-features-feature-text'))
    lst = css_for(rules, lambda s: s.endswith('.sow-features-list') and 'feature' not in s.split('.sow-features-list')[-1])
    gap = lst.get('gap', '25px').split()
    return 'SiteOrigin_Widget_Features_Widget', {
        'features': feats,
        'fonts': {
            'title_options': {'tag': title_tag, 'size': tcss.get('font-size', ''), 'color': tcss.get('color', ''), 'margin_bottom': ''},
            'text_options': {'size': xcss.get('font-size', ''), 'color': xcss.get('color', '')},
            'more_text_options': {},
        },
        'container_shape': 'none',
        'container_size': icon_size,
        'icon_size': icon_size,
        'icon_size_custom': True,
        'per_row': per_row,
        'feature_spacing': gap[0] + ' ' + gap[-1],
        'responsive': True,
        'title_link': False,
        'icon_link': False,
        'new_window': False,
        '_sow_form_id': wid(),
    }


def w_button(el):
    box, rules = sow_class(el, 'button')
    a = box.select_one('a')
    base = box.select_one('.ow-button-base')
    align = 'left'
    for c in base.get('class', []):
        if c.startswith('ow-button-align-'):
            align = c.rsplit('-', 1)[1]
    bcss = css_for(rules, lambda s: s.endswith('.ow-button-base a'))
    theme = [c for c in box['class'] if c.startswith('so-widget-sow-button-')][0].split('-')[4]
    bg = bcss.get('background', '') or bcss.get('background-color', '')
    m = re.search(r'#[0-9a-fA-F]{6}', bg)
    return 'SiteOrigin_Widget_Button_Widget', {
        'text': a.get_text(strip=True),
        'url': internal(a.get('href', '')),
        'new_window': a.get('target') == '_blank',
        'button_icon': {'icon_selected': '', 'icon_placement': 'left'},
        'design': {
            'align': align,
            'theme': theme if theme in ('atom', 'flat', 'wire') else 'flat',
            'button_color': m.group(0) if m else '#b96e2b',
            'text_color': bcss.get('color', '#ffffff'),
            'hover': True,
            'font_size': bcss.get('font-size', '1em'),
            'rounding': '0.5em 0.5em 0.5em 0.5em',
            'padding': '1em',
        },
        '_sow_form_id': wid(),
    }


def w_post_carousel(el):
    t = el.select_one('.sow-carousel-title .widget-title')
    return 'SiteOrigin_Widget_PostCarousel_Widget', {
        'title': t.get_text(strip=True) if t else '',
        'image_size': 'medium',
        'link_target': 'same',
        'posts': 'post_type=post&date_type=relative&orderby=date&order=DESC&posts_per_page=6&sticky=',
        '_sow_form_id': wid(),
    }


def w_testimonials(el):
    t = el.select_one('.widget-title')
    items = []
    for bq in el.select('blockquote'):
        q = bq.select_one('.testimonial__quote').get_text(' ', strip=True)
        q = q.replace('�', '’')
        paras = [p.strip() for p in re.split(r'n{2}(?=[A-Z])|\\n\\n', q) if p.strip()]
        author = bq.select_one('.testimonial__author-name').get_text(' ', strip=True).strip('�—- ')
        items.append({'quote': '\n\n'.join(paras), 'author': author or 'Yelp user'})
    return 'AP_Testimonials_Widget', {'title': t.get_text(strip=True) if t else 'Testimonials', 'testimonials': items, '_sow_form_id': wid()}


def w_gform(el):
    t = el.select_one('.widget-title')
    return 'AP_Contact_Form_Widget', {'title': t.get_text(strip=True) if t else 'Contact us', 'button': 'Submit', '_sow_form_id': wid()}


def w_block(el):
    inner = el.decode_contents()
    return 'WP_Widget_Custom_HTML', {'title': '', 'content': relink(clean_text_html(inner))}


def w_person(el):
    img = el.select_one('img')
    name = el.select_one('.person-profile__name')
    label = el.select_one('.person-profile__tag, .person-profile__label')
    desc = el.select_one('.person-profile__description')
    return 'AP_Person_Profile_Widget', {
        'image': img_token(img.get('src')) if img else '',
        'name': name.get_text(strip=True) if name else '',
        'label': label.get_text(strip=True) if label else '',
        'description': relink(clean_text_html(desc.decode_contents())) if desc else '',
        '_sow_form_id': wid(),
    }


def w_position(el):
    title = el.select_one('.open-position__details-title, .open-position__title, h3, h4')
    loc = el.select_one('.open-position__details-item-text')
    body = el.select_one('.open-position__content, .open-position__text') or el
    return 'AP_Open_Position_Widget', {
        'title': title.get_text(strip=True) if title else '',
        'location': loc.get_text(strip=True) if loc else '',
        'text': relink(clean_text_html(body.decode_contents())),
        '_sow_form_id': wid(),
    }


def w_post_tiles(el):
    t = el.select_one('.widget-title')
    return 'AP_Post_Tiles_Widget', {'title': t.get_text(strip=True) if t else '', 'count': 6, '_sow_form_id': wid()}


HANDLERS = {
    'widget_text': w_text,
    'widget_custom_html': w_custom_html,
    'widget_sow-editor': w_editor,
    'widget_sow-headline': w_headline,
    'widget_sow-image': w_image,
    'widget_media_image': w_media_image,
    'widget_sow-features': w_features,
    'widget_sow-button': w_button,
    'widget_sow-post-carousel': w_post_carousel,
    'widget_pw_testimonials': w_testimonials,
    'widget_gform_widget': w_gform,
    'widget_block': w_block,
    'widget_pw_person_profile': w_person,
    'widget_pw_open_position': w_position,
    'widget_pw_post_tiles': w_post_tiles,
}

# ---------------------------------------------------------------- layout


def convert_layout(layout_el, rules, pid):
    data = {'widgets': [], 'grids': [], 'grid_cells': []}
    rows = layout_el.find_all('div', class_='panel-grid', recursive=False)
    for gi, row in enumerate(rows):
        rid = row.get('id')
        rstyle_el = row.find('div', class_='panel-row-style', recursive=False)
        container = rstyle_el or row
        cells = container.find_all('div', class_='panel-grid-cell', recursive=False)
        rdecl = css_for(rules, lambda s, r=rid: re.fullmatch(r'#%s\s*>\s*\.panel-row-style' % re.escape(r), s) is not None)
        rmob = css_for(rules, lambda s, r=rid: re.fullmatch(r'#%s\s*>\s*\.panel-row-style' % re.escape(r), s) is not None, '780')
        gstyle = style_from(rdecl, rmob, 'row')
        stretch = rstyle_el.get('data-stretch-type') if rstyle_el else None
        if stretch == 'full':
            gstyle['row_stretch'] = 'full'
        elif stretch == 'full-width-stretch':
            gstyle['row_stretch'] = 'full-stretched'
        mb = css_for(rules, lambda s, r=rid: s == '#' + r)
        if 'margin-bottom' in mb:
            gstyle['bottom_margin'] = mb['margin-bottom']
        al = css_for(rules, lambda s, r=rid: s.startswith('#%s.panel-has-style' % r) or s.startswith('#%s.panel-no-style' % r))
        if al.get('align-items'):
            gstyle['cell_alignment'] = al['align-items']
        if rstyle_el:
            extra = [c for c in rstyle_el.get('class', []) if c not in ('panel-row-style', 'siteorigin-panels-stretch') and not c.startswith('panel-row-style-for-')]
            if extra:
                gstyle['class'] = ' '.join(extra)
            if rstyle_el.get('id'):
                gstyle['id'] = rstyle_el['id']
        data['grids'].append({'cells': len(cells), 'style': gstyle})
        for ci, cell in enumerate(cells):
            cid = cell.get('id')
            cw = css_for(rules, lambda s, c=cid: s == '#' + c)
            m = re.search(r'(\d+(?:\.\d+)?)%', cw.get('width', ''))
            weight = round(float(m.group(1)) / 100, 4) if m else round(1 / len(cells), 4)
            cstyle_el = cell.find('div', class_='panel-cell-style', recursive=False)
            cdecl = css_for(rules, lambda s, c=cid: re.fullmatch(r'#%s\s*>\s*\.panel-cell-style' % re.escape(c), s) is not None)
            data['grid_cells'].append({'grid': gi, 'index': ci, 'weight': weight, 'style': style_from(cdecl, {}, 'cell') if cdecl else {}})
            wcontainer = cstyle_el or cell
            for wi, w in enumerate(wcontainer.find_all('div', class_='so-panel', recursive=False)):
                # Custom HTML panels carry an extra leading "widget_text" class; the real type follows "widget".
                after = w['class'][w['class'].index('widget') + 1:] if 'widget' in w['class'] else w['class']
                kind = next((c for c in after if c.startswith('widget_')), None)
                wid_ = w.get('id')
                wstyle_el = w.find('div', class_='panel-widget-style', recursive=False)
                wdecl = css_for(rules, lambda s, x=wid_: re.fullmatch(r'#%s\s*>\s*\.panel-widget-style' % re.escape(x), s) is not None)
                wmob = css_for(rules, lambda s, x=wid_: re.fullmatch(r'#%s\s*>\s*\.panel-widget-style' % re.escape(x), s) is not None, '780')
                wmargin = css_for(rules, lambda s, x=wid_: s.endswith('#' + x))
                wst = style_from(wdecl, wmob, 'widget')
                if 'margin' in wmargin:
                    wst['margin'] = four(wmargin['margin'])
                if kind == 'widget_siteorigin-panels-builder':
                    inner = w.select_one('.panel-layout')
                    sub = convert_layout(inner, rules, pid)
                    cls, inst = 'SiteOrigin_Panels_Widgets_Layout', {'panels_data': sub, 'builder_id': wid()}
                else:
                    handler = HANDLERS.get(kind)
                    if kind is None and not w.get_text(strip=True):
                        continue  # empty panel left by a removed plugin widget
                    if not handler:
                        print('  !! unhandled widget', kind, wid_, file=sys.stderr)
                        continue
                    cls, inst = handler(w)
                inst['panels_info'] = {
                    'class': cls,
                    'grid': gi,
                    'cell': ci,
                    'id': len(data['widgets']),
                    'widget_id': wid(),
                    'style': wst,
                }
                if cls == 'AP_Contact_Form_Widget' and wst.get('background'):
                    inst['light'] = True
                data['widgets'].append(inst)
    return data


# ---------------------------------------------------------------- pages and posts


def key_for(url):
    p = urlparse(url).path.strip('/')
    return p.replace('/', '__') or 'home'


def seo(soup):
    t = soup.title.get_text() if soup.title else ''
    d = soup.select_one('meta[name=description]')
    og = soup.select_one('meta[property="og:image"]')
    return {
        'title': htmlmod.unescape(t.strip()),
        'description': d['content'] if d else '',
        'og_image': track(og['content']) if og and '/wp-content/uploads/' in og['content'] else '',
    }


def convert_page(url):
    key = key_for(url)
    raw = open(os.path.join(RES, 'html', key + '.html'), encoding='utf8').read()
    soup = BeautifulSoup(raw, 'lxml')
    css = ''.join(m for m in re.findall(r'<style[^>]*id="siteorigin-panels-layouts-head"[^>]*>(.*?)</style>', raw, re.S))
    rules = parse_css(css)
    path = urlparse(url).path.strip('/')
    parts = path.split('/') if path else []
    h1 = soup.select_one('.page-header__title') or soup.select_one('.jumbotron-content__title') or soup.select_one('h1')
    page = {
        'key': key,
        'url': url,
        'slug': parts[-1] if parts else 'home',
        'parent': '__'.join(parts[:-1]) if len(parts) > 1 else '',
        'title': h1.get_text(' ', strip=True) if h1 else key,
        'seo': seo(soup),
        'front_page': key == 'home',
    }
    pid_m = re.search(r'page-id-(\d+)', ' '.join(soup.body.get('class', [])))
    layout = soup.select_one('.entry-content > .panel-layout, .hentry__content > .panel-layout, div[id^="pl-"].panel-layout')
    if layout:
        page['panels_data'] = convert_layout(layout, rules, pid_m.group(1) if pid_m else '0')
    else:
        ec = soup.select_one('.entry-content') or soup.select_one('.hentry__content')
        page['content'] = relink(clean_text_html(ec.decode_contents())) if ec else ''
    if key == 'home':
        slides = []
        for item in soup.select('.jumbotron .carousel-item img'):
            slides.append({'image': img_token(item.get('src')), 'alt': item.get('alt', '').strip()})
        cap = soup.select_one('.jumbotron-content')
        btn = cap.select_one('a') if cap else None
        page['hero'] = {
            'slides': slides,
            'eyebrow': 'Open 24/7 for emergencies across the Bay Area',
            'title': soup.select_one('.jumbotron-content__title').get_text(strip=True),
            'text': 'Repairs, drain and sewer work, and water heaters for homes and businesses. A locally owned team with over 20 years in San Francisco.',
            'button_text': 'Call (415) 744-4944',
            'button_url': btn.get('href', '') if btn else 'tel:+14157444944',
            'booking': True,
            'rating': '480 Google reviews',
            'points': [{'text': 'Free estimates'}, {'text': 'Licensed, CA #1009195'}],
        }
        page['panels_data'] = redesign_home(page['panels_data'])
    if page.get('panels_data'):
        drop_visit_row(page['panels_data'])
        if key != 'home':
            design_inner(page['panels_data'])
    return page


SAND = '#f7f3ee'



TEXT_WIDGETS = ('WP_Widget_Text', 'SiteOrigin_Widget_Editor_Widget')


def _rows(pd):
    """panels_data -> [(row_style, [(weight, [widgets])])], the shape _assemble takes."""
    rows = []
    for gi, g in enumerate(pd['grids']):
        cells = [c for c in pd['grid_cells'] if c['grid'] == gi]
        rows.append((g.get('style', {}), [
            (c['weight'], [w for w in pd['widgets'] if w['panels_info']['grid'] == gi and w['panels_info']['cell'] == ci])
            for ci, c in enumerate(cells)]))
    return rows


def _plain(w):
    return re.sub(r'<[^>]+>|\s+', ' ', w.get('text') or '').strip()


def _merge_rows(rows):
    """Tidy the old page structure: no empty rows, the opening graphic beside the opening text,
    one-line text rows joined to the section after them, a heading above reviews."""
    rows = [r for r in rows if any(ws for _, ws in r[1])]
    only = lambda r, kinds: len(r[1]) == 1 and r[1][0][1] and all(w['panels_info']['class'] in kinds for w in r[1][0][1])
    if len(rows) > 1 and only(rows[0], ('SiteOrigin_Widget_Image_Widget',)) and only(rows[1], TEXT_WIDGETS):
        rows[0:2] = [({}, [(0.56, rows[1][1][0][1]), (0.44, rows[0][1][0][1])])]
    i = 0
    while i < len(rows) - 1:
        short = rows[i][1][0][1] and sum(len(_plain(w)) for w in rows[i][1][0][1]) < 350
        heading = any(re.search(r'<h[1-6]', w.get('text') or '') or w.get('title') for w in rows[i][1][0][1])
        if only(rows[i], TEXT_WIDGETS) and short and not heading:
            st, cells = rows[i + 1]
            cells = [(cells[0][0], rows[i][1][0][1] + cells[0][1])] + cells[1:]
            rows[i:i + 2] = [(st, cells)]
            continue
        i += 1
    for st, cells in rows:
        ws = [w for _, c in cells for w in c]
        if any(w['panels_info']['class'] == 'AP_Google_Reviews_Widget' for w in ws) and \
                not any(w['panels_info']['class'] == 'SiteOrigin_Widget_Headline_Widget' for w in ws):
            cells[0][1].insert(0, _headline('What our customers say', 'Reviews', 'left'))
    return rows


def design_inner(pd):
    """Inner pages: every row becomes a full-width section, white and sand in turn; text rows keep a
    readable width, text + photo rows become splits, reviews and features get their own styles.
    Only Page Builder row and widget styles change, so all of it stays editable."""
    pd.update(_assemble(_merge_rows(_rows(pd))))
    sand = False
    for gi, grid in enumerate(pd['grids']):
        ws = [w for w in pd['widgets'] if w['panels_info']['grid'] == gi]
        kinds = {w['panels_info']['class'] for w in ws}
        cells = [c for c in pd['grid_cells'] if c['grid'] == gi]
        classes = ['ap-section']
        st = {'row_stretch': 'full', 'bottom_margin': '0px'}
        if 'AP_Google_Reviews_Widget' in kinds or 'AP_Testimonials_Widget' in kinds:
            classes.append('ap-reviews')
        elif 'AP_Contact_Form_Widget' in kinds and len(cells) > 1:
            classes.append('ap-with-form')
            st['gutter'] = '56px'
        elif len(cells) > 1 and any(c.endswith('Image_Widget') for c in kinds):
            classes.append('ap-split')
            st.update({'gutter': '64px', 'cell_alignment': 'center'})
        elif len(cells) > 1:
            st['gutter'] = '48px'
        elif kinds <= {'SiteOrigin_Widget_Image_Widget'}:
            classes.append('ap-banner')
        elif 'SiteOrigin_Widget_Features_Widget' in kinds:
            classes.append('ap-features')
        else:
            classes.append('ap-prose')
        if sand:
            classes.append('ap-sand')
            st['background'] = SAND
        sand = not sand
        st['class'] = ' '.join(classes)
        grid['style'] = st
        for c in cells:
            c['style'] = {}
        for w in ws:
            info = w['panels_info']
            keep = {k: v for k, v in info.get('style', {}).items() if k not in ('padding', 'margin', 'background', 'mobile_padding', 'class', 'border_color', 'border_thickness')}
            if info['class'] == 'SiteOrigin_Widget_Image_Widget':
                keep['class'] = 'ap-photo'
            elif info['class'] == 'AP_Contact_Form_Widget':
                keep['class'] = 'ap-sticky ap-form-card'
                w.pop('light', None)
            info['style'] = keep
            h = w.get('headline')
            if isinstance(h, dict):
                for part in ('headline', 'sub_headline'):
                    if isinstance(w.get(part), dict):
                        w[part]['align'] = 'left' if 'ap-features' not in classes else 'center'
                        w[part]['margin'] = ''


def drop_visit_row(pd):
    """The dark "map + company details" row repeats on most pages. The theme now shows it once,
    above the footer on every page (widget area "Before footer", AP Visit widget), so it is removed here."""
    for gi in [gi for gi in range(len(pd['grids']))
               if any('google.com/maps' in (w.get('text') or '') for w in pd['widgets'] if w['panels_info']['grid'] == gi)][::-1]:
        pd['widgets'] = [w for w in pd['widgets'] if w['panels_info']['grid'] != gi]
        pd['grid_cells'] = [c for c in pd['grid_cells'] if c['grid'] != gi]
        del pd['grids'][gi]
        for w in pd['widgets']:
            if w['panels_info']['grid'] > gi:
                w['panels_info']['grid'] -= 1
        for c in pd['grid_cells']:
            if c['grid'] > gi:
                c['grid'] -= 1
    for i, w in enumerate(pd['widgets']):
        w['panels_info']['id'] = i


# ---------------------------------------------------------------- home page layout

def _strip(html):
    return htmlmod.unescape(re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html or ''))).strip()


def _w(cls, inst, style=None):
    inst = dict(inst)
    inst['panels_info'] = {'class': cls, 'style': style or {}}
    return inst


def _headline(head, sub='', align='center', tag='h2'):
    part = lambda text, t: {'text': text, 'tag': t, 'align': align, 'mobile_align': '', 'color': '', 'font_size': '',
                            'line_height': '', 'margin': '', 'new_window': False, 'destination_url': ''}
    return _w('SiteOrigin_Widget_Headline_Widget', {
        'headline': part(head, tag),
        'sub_headline': part(sub, 'p'),
        'divider': {'style': 'none', 'color': '#eeeeee', 'thickness': 1, 'align': align, 'width': '80%', 'margin': ''},
        'order': ['sub_headline', 'headline', 'divider'],
        'fittext': False,
        '_sow_form_id': wid(),
    })


def _image(token, alt, style_class='ap-photo'):
    return _w('SiteOrigin_Widget_Image_Widget', {
        'image': token, 'image_fallback': '', 'size': 'full', 'align': 'default', 'title_align': 'default',
        'title': '', 'title_position': 'hidden', 'alt': alt, 'url': '', 'new_window': False, 'bound': True,
        'full_width': True, '_sow_form_id': wid(),
    }, {'class': style_class})


def _assemble(rows):
    """rows: list of (row_style, [(weight, [widgets])])  ->  panels_data."""
    data = {'widgets': [], 'grids': [], 'grid_cells': []}
    for gi, (style, cells) in enumerate(rows):
        st = {'bottom_margin': '0px'}
        st.update(style)
        data['grids'].append({'cells': len(cells), 'style': st})
        for ci, (weight, widgets) in enumerate(cells):
            data['grid_cells'].append({'grid': gi, 'index': ci, 'weight': weight, 'style': {}})
            for w in widgets:
                w = dict(w)
                info = dict(w.get('panels_info', {}))
                info.update({'grid': gi, 'cell': ci, 'id': len(data['widgets']), 'widget_id': info.get('widget_id') or wid()})
                info.setdefault('style', {})
                w['panels_info'] = info
                data['widgets'].append(w)
    return data


def redesign_home(pd):
    """The upgraded home page: same copy and photos as the live site, new section order and design.
    Every block stays a normal Page Builder widget the owner can edit."""
    by = {}
    for w in pd['widgets']:
        by.setdefault(w['panels_info']['grid'], []).append(w)
    g = lambda gi, cls, n=0: [w for w in by.get(gi, []) if w['panels_info']['class'] == cls][n]
    H, E, I = 'SiteOrigin_Widget_Headline_Widget', 'SiteOrigin_Widget_Editor_Widget', 'SiteOrigin_Widget_Image_Widget'

    feats = dict(g(0, 'SiteOrigin_Widget_Features_Widget'))
    feats['features'] = [dict(f, container_position='left') for f in feats['features']]
    feats['per_row'] = 4
    feats['panels_info'] = {'class': feats['panels_info']['class'], 'style': {}}

    intro = g(0, E)
    intro_head = _headline('Your local plumbers in San Francisco, CA', _strip(g(0, H, 1)['headline']['text']), 'left')

    services = []
    for ci, (title, url) in enumerate([
        ('Plumbing repair and installation', '/plumbing-services-sf/'),
        ('Drain cleaning and sewer repair', '/plumbing-services-sf/sewer-drain-repair/'),
        ('Water heater services', '/plumbing-services-sf/water-heater/'),
    ]):
        img = [w for w in by[2] if w['panels_info']['class'] == I and w['panels_info']['cell'] == ci][0]
        txt = [w for w in by[2] if w['panels_info']['class'] == E and w['panels_info']['cell'] == ci][0]
        services.append({'image': img['image'], 'title': title, 'text': _strip(txt['text']), 'url': url})
    cards = _w('AP_Service_Cards_Widget', {'cards': services, 'link_text': 'Learn more', 'columns': '3', '_sow_form_id': wid()})

    offer_text = dict(g(3, E))
    offer_text['panels_info'] = {'class': E, 'style': {'class': 'ap-cols-list'}}
    call = _w('AP_Call_Card_Widget', {
        'title': 'Plumbing emergency?',
        'text': 'Call us any time, day or night. Our plumbers cover San Francisco, San Mateo County and the Bay Area.',
        'points': [{'text': 'Rapid 24/7 response'}, {'text': 'Free estimates'}, {'text': 'Over 20 years of experience'}, {'text': 'Licensed, CA #1009195'}],
        'phone': True, 'booking': True, '_sow_form_id': wid(),
    }, {'class': 'ap-sticky'})

    emerg_img = dict(g(5, I))
    emerg_img['panels_info'] = {'class': I, 'style': {'class': 'ap-photo'}}
    emerg_head = _headline(_strip(g(5, H)['headline']['text']), 'Emergency plumbing', 'left')

    heater_head = _headline(_strip(g(6, H)['headline']['text']), 'Water heaters', 'left')
    heater_img = _image(img_token('https://advancedplumbingsf.com/wp-content/uploads/2018/08/advanced-plumbing-drain-water-heater-repair-slide-e1534818874104.jpg'), 'Water heater repair by Advanced Plumbing & Drain', 'ap-photo ap-photo--crop')
    team_img = _image(img_token('https://advancedplumbingsf.com/wp-content/uploads/2018/11/group-slider.jpg'), 'The Advanced Plumbing & Drain team')

    badges = []
    for w in sorted([w for w in by[7] if w['panels_info']['class'] == I], key=lambda w: w['panels_info']['cell']):
        b = dict(w)
        b['panels_info'] = {'class': I, 'style': {}}
        badges.append(b)

    reviews = dict(g(8, 'AP_Google_Reviews_Widget'))
    reviews['title'] = ''
    reviews['panels_info'] = {'class': reviews['panels_info']['class'], 'style': {}}
    testi = dict(g(4, 'AP_Testimonials_Widget'))
    testi['title'] = 'From our Yelp reviews'
    testi['panels_info'] = {'class': testi['panels_info']['class'], 'style': {}}

    blog = _w('AP_Post_Tiles_Widget', {'title': '', 'count': 3, 'category': '', 'pagination': False, '_sow_form_id': wid()})

    sand = {'row_stretch': 'full', 'background': '#f7f3ee'}
    rows = [
        ({'class': 'ap-trust'}, [(1, [feats])]),
        ({'class': 'ap-section ap-section--top', 'gutter': '64px'}, [(0.42, [intro_head]), (0.58, [intro])]),
        ({'class': 'ap-section--bottom'}, [(1, [team_img])]),
        (dict(sand, **{'class': 'ap-section'}), [(1, [_headline('From repairs to installations, we cover all your plumbing needs', 'Our plumbing services'), cards])]),
        ({'class': 'ap-section', 'gutter': '56px'}, [(0.62, [_headline(_strip(g(3, H, 1)['headline']['text']), 'Serving San Francisco, San Mateo County and the Bay Area', 'left'), offer_text, g(3, 'SiteOrigin_Widget_Button_Widget')]), (0.38, [call])]),
        ({'row_stretch': 'full', 'background': '#1d2227', 'class': 'ap-section ap-dark', 'cell_alignment': 'center', 'gutter': '64px'}, [(0.45, [emerg_img]), (0.55, [emerg_head, g(5, E)])]),
        ({'class': 'ap-section', 'cell_alignment': 'center', 'gutter': '64px'}, [(0.55, [heater_head, g(6, E)]), (0.45, [heater_img])]),
        (dict(sand, **{'class': 'ap-section--tight ap-badges', 'cell_alignment': 'center', 'gutter': '48px'}),
         [(0.34, [_headline('Licensed, accredited and top rated', 'Trusted in the Bay Area', 'left')]), (0.66, badges)]),
        ({'class': 'ap-section'}, [(1, [_headline('What our customers say', 'Reviews'), reviews])]),
        (dict(sand, **{'class': 'ap-section'}), [(1, [testi])]),
        ({'class': 'ap-section'}, [(1, [_headline('Plumbing tips from our team', 'From the blog'), blog])]),
    ]
    return _assemble(rows)


def convert_post(url):
    key = key_for(url)
    raw = open(os.path.join(RES, 'html', key + '.html'), encoding='utf8').read()
    soup = BeautifulSoup(raw, 'lxml')
    art = soup.select_one('article') or soup
    title = art.select_one('.hentry__title, h1')
    date = soup.select_one('meta[property="article:published_time"]') or art.select_one('time[datetime]')
    mod = soup.select_one('meta[property="article:modified_time"]')
    cats = [a.get_text(strip=True) for a in art.select('.meta__item--categories a')]
    tags = [a.get_text(strip=True) for a in art.select('.meta__item--tags a')]
    author = art.select_one('.meta__item--author')
    feat = art.select_one('.hentry__header .hentry__featured-image')
    ec = art.select_one('.hentry__content, .entry-content')
    if ec:
        for junk in ec.select('.saboxplugin-wrap, .yarpp, .yarpp-related, .sharedaddy, script, style, .ti-widget'):
            junk.decompose()
    return {
        'key': key,
        'url': url,
        'slug': urlparse(url).path.strip('/').split('/')[-1],
        'title': title.get_text(' ', strip=True) if title else key,
        'date': (date.get('content') or date.get('datetime', '')) if date else '',
        'modified': mod['content'] if mod else '',
        'categories': cats,
        'tags': tags,
        'author': author.get_text(strip=True) if author else '',
        'featured': track(feat.get('src')) if feat else '',
        'featured_alt': feat.get('alt', '') if feat else '',
        'seo': seo(soup),
        'content': relink(clean_text_html(ec.decode_contents())) if ec else '',
    }


def convert_menus():
    """Main, footer and company menus from the home page markup."""
    soup = BeautifulSoup(open(os.path.join(RES, 'html', 'home.html'), encoding='utf8').read(), 'lxml')

    def walk(ul):
        items = []
        for li in ul.find_all('li', recursive=False):
            a = li.find('a', recursive=False)
            sub = li.find('ul', recursive=False)
            items.append({
                'title': htmlmod.unescape(a.get_text(strip=True)),
                'url': internal(a.get('href', '#')),
                'children': walk(sub) if sub is not None else [],
            })
        return items

    return {
        'main': walk(soup.select_one('#menu-main-menu')),
        'footer': walk(soup.select_one('#menu-footer')),
        'company': walk(soup.select_one('#menu-company')),
    }


def convert_reviews():
    """Google reviews from the review widget snapshot on the home page."""
    soup = BeautifulSoup(open(os.path.join(RES, 'html', 'home.html'), encoding='utf8').read(), 'lxml')
    out = []
    for r in soup.select('.ti-review-item'):
        name = r.select_one('.ti-name')
        text = r.select_one('.ti-review-content, .ti-review-text-container')
        if name is None or text is None:
            continue
        for x in text.select('.ti-read-more, .ti-reply-by-owner-title, .ti-reply-by-owner'):
            x.decompose()
        t = text.get_text('\n', strip=True)
        out.append({'name': name.get_text(strip=True), 'rating': len(r.select('img.ti-star')) or 5, 'text': t})
    summary = soup.select_one('.ti-rating-text')
    return {'summary': summary.get_text(' ', strip=True) if summary is not None else '', 'reviews': out}


def main():
    os.makedirs(os.path.join(OUT, 'pages'), exist_ok=True)
    os.makedirs(os.path.join(OUT, 'posts'), exist_ok=True)
    pages = [l.strip() for l in open(os.path.join(RES, 'page-urls.txt')) if l.strip()]
    posts = [l.strip() for l in open(os.path.join(RES, 'post-urls.txt')) if l.strip()]
    for u in pages:
        p = convert_page(u)
        json.dump(p, open(os.path.join(OUT, 'pages', p['key'] + '.json'), 'w', encoding='utf8'), ensure_ascii=False, indent=1)
        n = len(p.get('panels_data', {}).get('widgets', [])) if 'panels_data' in p else 'plain'
        print('page', p['key'], n)
    for u in posts:
        try:
            p = convert_post(u)
        except Exception as e:
            print('  !! post failed', u, repr(e), file=sys.stderr)
            raise
        json.dump(p, open(os.path.join(OUT, 'posts', p['key'] + '.json'), 'w', encoding='utf8'), ensure_ascii=False, indent=1)
    print('posts', len(posts))
    with open(os.path.join(OUT, 'menus.json'), 'w', encoding='utf8') as fh:
        json.dump(convert_menus(), fh, ensure_ascii=False, indent=1)
    with open(os.path.join(OUT, 'reviews.json'), 'w', encoding='utf8') as fh:
        json.dump(convert_reviews(), fh, ensure_ascii=False, indent=1)
    with open(os.path.join(OUT, 'images.json'), 'w', encoding='utf8') as fh:
        json.dump(sorted(IMAGES), fh, indent=1)
    print('images', len(IMAGES))


if __name__ == '__main__':
    main()
