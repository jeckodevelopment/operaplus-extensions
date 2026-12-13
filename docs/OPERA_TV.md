# Opera+ TV

The Opera+ TV content plugin provides the native article field `opera-tv-youtube` and expands the `{operaplus-tv-video}` placeholder to a YouTube privacy-enhanced player. It reads the category configured in the Opera+ template style and assigns the field only to those Joomla article categories. The installer skips field creation when no category is configured; configure the template category, then install or update the Opera+ Extensions package.

Accepted URL forms use HTTPS on youtube.com, www.youtube.com, m.youtube.com, or youtu.be and contain an 11-character video ID. The plugin does not autoplay. Invalid or missing URLs remove the placeholder without outputting an unsafe iframe.
