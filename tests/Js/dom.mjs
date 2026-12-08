/**
 * Just enough of a DOM to read the HTML the server renders: elements with attributes, text with the
 * five entities Markup emits, and void <br>. The serializer reads nothing more than this.
 */
const ENTITIES = { '&amp;': '&', '&lt;': '<', '&gt;': '>', '&quot;': '"', '&#039;': "'", '&nbsp;': '\u00a0' };

const decode = (text) => text.replace(/&(?:amp|lt|gt|quot|#039|nbsp);/g, (entity) => ENTITIES[entity]);

const textContent = (node) => (node.nodeType === 3 ? node.data : node.childNodes.map(textContent).join(''));

const element = (name, attributes) => ({
    nodeType: 1,
    nodeName: name.toUpperCase(),
    childNodes: [],
    getAttribute: (key) => attributes[key] ?? null,
    get textContent() {
        return textContent(this);
    },
});

export const text = (data) => ({ nodeType: 3, data, childNodes: [] });

export function parse(html) {
    const root = element('div', {});
    const open = [root];
    const token = /<(\/?)([a-z0-9]+)((?:\s+[a-z-]+="[^"]*")*)\s*>|([^<]+)/gi;

    for (const [, closing, name, attributes, data] of html.matchAll(token)) {
        const parent = open[open.length - 1];

        if (data !== undefined) {
            parent.childNodes.push(text(decode(data)));
        } else if (closing) {
            open.pop();
        } else {
            const pairs = [...attributes.matchAll(/([a-z-]+)="([^"]*)"/g)].map(([, key, value]) => [key, decode(value)]);
            const child = element(name, Object.fromEntries(pairs));
            parent.childNodes.push(child);

            if (child.nodeName !== 'BR') {
                open.push(child);
            }
        }
    }

    return root;
}
