import { describe, expect, it } from 'vitest';

/*
 * The module's stylesheet is imported into the `module-utilities` cascade layer, below the
 * core's `utilities`, so the core wins any tie (resources/css/app.css in the core). A class of
 * the module therefore loses to any class the core happens to ship for the same property: with
 * `text-primary-800 dark:text-primary-100` the core's `.text-primary-800` beat the module's dark
 * variant and the text stayed dark (#42); with `text-(--x) hover:text-primary-600
 * dark:hover:text-(--color-primary-400)` the core's `hover:text-primary-600` would beat the dark
 * hover (#49). Whether it breaks depends on what the core uses at the time, so the rule holds
 * for every class list.
 *
 * When a class list sets the colour of one property more than once (a plain colour and its
 * variants, `dark:`, `hover:`, `focus:`, `sm:`, `aria-[…]:`, `group-hover/x:`, `*:`…, or several
 * variants), every one of them is written through the variables (`text-(--color-primary-800)
 * dark:text-(--color-primary-100)`, `text-(color:--x)`, `text-[var(--x)]`,
 * `text-[--theme(--color-red-700)]`) or as an arbitrary value: the core never ships those
 * classes, so they all live in the module's layer and the one that should win does. The keywords
 * `current`, `transparent` and `inherit` are colours too; no variable holds them, so they are
 * written as arbitrary values (`border-[transparent]`, `text-[currentColor]`, `bg-[inherit]`).
 * A single colour class of a property has nothing of the module's to beat and is free.
 *
 * A class counts as a colour only when its value is one (COLOUR): a palette shade, a colour of
 * the core's theme, a keyword, a named colour, or a variable or arbitrary value of a colour type
 * (with or without a fallback, in any case, with the `!` suffix). Anything else (sizes, widths,
 * offsets, positions, gradients, shadow sizes, images) is not a colour, so a new kind of value
 * never turns into a false alarm. The shadows' own colours are properties of their own
 * (`shadow-<colour>`, `inset-shadow-…`, `inset-ring-…`, `text-shadow-…`, `drop-shadow-…`), and
 * `fill-none` / `stroke-none` (and `fill-[none]`, `stroke-[none]`) compete with the other
 * `fill-*` / `stroke-*`. On `shadow-`, `inset-shadow-`, `drop-shadow-` and `text-shadow-` a
 * variable without a type (`shadow-(--x)`, `shadow-[var(--x)]`, `shadow-[--theme(…)]`) is the
 * whole shadow, not its colour, so the colour of a shadow is written with the type:
 * `shadow-(color:--x)`, `shadow-[color:var(--x)]` or a written colour. On any other property the
 * type is the colour, whatever the fallback (`text-(--x,1rem)`, `bg-[var(--x,_red)]`).
 *
 * Classes compete only on the same element: a variant that styles another one (a pseudo-element
 * such as `backdrop:` or `placeholder:`, the children with `*:` or `**:`, a descendant with
 * `[&_svg]:` or `[&>li]:`) is counted apart, with the other classes that style that same element.
 * An arbitrary selector without a combinator after `&` (`[&.is-active]:`, `[.dark_&]:`,
 * `[@supports(display:grid)]:`) styles the element itself.
 *
 * Every quoted string is a class list of its own. A double-quoted attribute that holds quoted
 * strings, on one line or over several as Prettier leaves it, is a Vue binding: an array or an
 * object (`:class="['x', 'y']"`, `:class="{ 'x': a }"`) applies all of them at once, so its
 * strings are read as one list, while each branch of a ternary (`:class="a ? 'x' : 'y'"`) is a
 * list of its own, with the strings outside the ternary. The `class` and the `:class` of one
 * element are one list too: the plain classes go with every branch of the binding.
 *
 * Limits, kept by hand:
 * - a colour in one string and another of the same property in another source string (a
 *   constant, a computed name) go unseen, and a template literal with `${…}` is read whole;
 * - an object whose keys exclude each other (`{ 'text-a': x, 'text-b': !x }`) is read as one list,
 *   so it is reported although they never apply together;
 * - two ternaries in one array are each read with the strings outside them, never with the other
 *   ternary's branches;
 * - telling another element apart from the element itself goes by the combinators after `&`, so
 *   an underscore inside an attribute value (`[&[data-x=a_b]]:`) or a `>` / `+` inside a
 *   pseudo-class (`[&:has(>svg)]:`) reads as another element;
 * - brackets nest one level (`has-[[data-x]]:`);
 * - the `!` suffix puts a class above the others of its layer, which this does not follow;
 * - a tag with an apostrophe or a quote without its pair before the `>` (`<a title='x>`) is
 *   read up to the next quote, so its classes may go unseen;
 * - a colour of the theme that is not in THEME_COLOUR is not seen until it is added;
 * - a named colour or a keyword inside an arbitrary value is seen only when it is in the lists
 *   below (the CSS named colours and `currentcolor`, `transparent`, `inherit`).
 */

/** Every component and script of the module, as text */
const SOURCES = import.meta.glob<string>('../../resources/js/**/*.{vue,ts}', {
    query: '?raw',
    import: 'default',
    eager: true,
});

/**
 * The properties a colour utility sets, the longest names first. `ring-offset-…`, `inset-ring-…`
 * and the shadow colours (`shadow-…`, `inset-shadow-…`, `text-shadow-…`, `drop-shadow-…`) are
 * properties of their own, apart from `ring-…` and `text-…`; a border side (`border-t-…`,
 * `border-x-…`, `border-s-…`) counts as `border`, since `border-…` sets that side too
 */
const COLOUR_PROPERTY =
    'inset-shadow|inset-ring|text-shadow|drop-shadow|ring-offset|border-[xytrblse]|shadow|bg|text|border|ring|fill|stroke|divide|outline|from|to|via|decoration|placeholder|caret|accent';

/**
 * One variant and its colon: a name (`dark`, `group-hover`, `@md`), a name with an arbitrary
 * value (`aria-[expanded=true]`, `has-[:checked]`, `data-[state=open]`), a bare arbitrary variant
 * (`[&_svg]`) or `*` / `**`, each optionally named (`group-hover/card`, `peer-checked/x`)
 */
const VARIANT = String.raw`(?:\*{1,2}|[a-z0-9@-]+(?:\[(?:[^\[\]\s]|\[[^\[\]\s]*\])*\])?|\[(?:[^\[\]\s]|\[[^\[\]\s]*\])*\])(?:\/[\w-]+)?:`;

/**
 * Variants that style another element than the one with the class: pseudo-elements, children,
 * and arbitrary selectors with a combinator (`_` for a space, `>`, `+`, `~`) after `&` or a
 * pseudo-element (`[&_svg]`, `[&>li]`, `[&::marker]`). `[&:hover]`, `[&.is-active]`,
 * `[.dark_&]` and `[@supports(…)]` style the element itself.
 */
const OTHER_ELEMENT =
    /^(?:before|after|backdrop|placeholder|file|marker|selection|first-letter|first-line|details-content|\*{1,2}|\[.*(?:&.*[_>+~]|::).*\])$/;

/** A utility of one of those properties, with its variants */
const UTILITY = new RegExp(
    `(?<![\\w(\\-\\[/*:\\]])((?:${VARIANT})*)(${COLOUR_PROPERTY})-([^\\s'"\`]+)`,
    'g'
);

/** Palettes with shades: the core's own and Tailwind's */
const PALETTE =
    'primary|accent|neutral|slate|gray|zinc|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|mauve|olive|mist|taupe';

/**
 * The colour names of the core's theme without a shade: the colours of its `@theme` (`bg-surface`,
 * `text-base-primary`, `shadow-depth`) and the classes it writes by hand for the page
 * (`border-default`, `text-primary`, `bg-success-light`, `text-tooltip-secondary`), in
 * resources/css/app.css of the core. The variables of `:root` that are not in `@theme`
 * (`--color-focus-ring`, `--color-border-strong`, `--color-secondary`…) make no class
 */
const THEME_COLOUR =
    'page|surface|muted|elevated|tooltip|tooltip-secondary|base-primary|base-secondary|base-muted|base-inverted|default|strong|primary|primary-light|(?:success|error|warning|info)(?:-bg|-light)?|depth|depth-strong|ring-tooltip';

/** The CSS named colours, for the arbitrary values (`bg-[red]`) */
const NAMED_COLOUR =
    'aliceblue|antiquewhite|aqua|aquamarine|azure|beige|bisque|blanchedalmond|blue|blueviolet|brown|burlywood|cadetblue|chartreuse|chocolate|coral|cornflowerblue|cornsilk|crimson|cyan|darkblue|darkcyan|darkgoldenrod|darkgray|darkgreen|darkgrey|darkkhaki|darkmagenta|darkolivegreen|darkorange|darkorchid|darkred|darksalmon|darkseagreen|darkslateblue|darkslategray|darkslategrey|darkturquoise|darkviolet|deeppink|deepskyblue|dimgray|dimgrey|dodgerblue|firebrick|floralwhite|forestgreen|fuchsia|gainsboro|ghostwhite|gold|goldenrod|gray|green|greenyellow|grey|honeydew|hotpink|indianred|indigo|ivory|khaki|lavender|lavenderblush|lawngreen|lemonchiffon|lightblue|lightcoral|lightcyan|lightgoldenrodyellow|lightgray|lightgreen|lightgrey|lightpink|lightsalmon|lightseagreen|lightskyblue|lightslategray|lightslategrey|lightsteelblue|lightyellow|lime|limegreen|linen|magenta|maroon|mediumaquamarine|mediumblue|mediumorchid|mediumpurple|mediumseagreen|mediumslateblue|mediumspringgreen|mediumturquoise|mediumvioletred|midnightblue|mintcream|mistyrose|moccasin|navajowhite|navy|oldlace|olive|olivedrab|orange|orangered|orchid|palegoldenrod|palegreen|paleturquoise|palevioletred|papayawhip|peachpuff|peru|pink|plum|powderblue|purple|rebeccapurple|red|rosybrown|royalblue|saddlebrown|salmon|sandybrown|seagreen|seashell|sienna|silver|skyblue|slateblue|slategray|slategrey|snow|springgreen|steelblue|tan|teal|thistle|tomato|turquoise|violet|wheat|white|whitesmoke|yellow|yellowgreen|black';

/** A colour written out inside an arbitrary value or as the fallback of a variable */
const WRITTEN_COLOUR = String.raw`(?:${NAMED_COLOUR}|currentcolor|transparent|inherit|#[0-9a-f]{3,8}|(?:rgba?|hsla?|hwb|oklch|oklab|lab|lch|color|color-mix)\([^\]]+\))`;

/** An opacity modifier: `/50`, `/[0.35]`, `/(--x)` */
const OPACITY = String.raw`(?:\/(?:\d+|\[[^\]]+\]|\([^)]+\)))?`;

/**
 * What counts as a colour, and nothing else (a size, a width, a position, a gradient, a shadow
 * size, an image…): a palette shade, a colour of the theme, a keyword, or a variable or arbitrary
 * value of a colour type: `(--x)`, `(--x,red)`, `(color:--x)`, `[color:…]`, `[var(--x)]`,
 * `[var(--x,red)]`, `[--theme(…)]`, `[#hex]`, `[red]`, `[rgb(…)]`, `[oklch(…)]`, `[currentcolor]`…,
 * in any case, with an opacity and the `!` suffix. Case does not matter (the `i` flag)
 */
const COLOUR = new RegExp(
    String.raw`^(?:(?:${PALETTE})-\d{2,3}|${THEME_COLOUR}|white|black|current|transparent|inherit|\((?:color:)?--[\w-]+(?:,.*)?\)|\[(?:color:[^\]]+|var\(--[\w-]+(?:,[^\]]*)?\)|--theme\([^\]]+\)|${WRITTEN_COLOUR})\])${OPACITY}!?$`,
    'i'
);

/** `fill-none` and `stroke-none` set the paint to nothing, so they compete with the other `fill-*` / `stroke-*` */
const NO_PAINT = /^(?:fill|stroke)$/;
const NO_PAINT_VALUE = /^(?:none|\[none\])!?$/i;

/** The shadow utilities, whose variable without a type is the whole shadow */
const SHADOW = /^(?:shadow|inset-shadow|drop-shadow|text-shadow)$/;
const UNTYPED_VARIABLE = /^(?:\((?!color:)--|\[var\(|\[--theme\()/i;

/** Whether the value of a utility of that property is a colour */
function isColour(property: string, value: string): boolean {
    if (NO_PAINT.test(property) && NO_PAINT_VALUE.test(value)) {
        return true;
    }

    return COLOUR.test(value) && !(SHADOW.test(property) && UNTYPED_VARIABLE.test(value));
}

/**
 * The forms the core never ships: a variable or an arbitrary value (`(--x)`, `(color:--x)`,
 * `[var(--x)]`, `[--theme(…)]`, `[#hex]`, `[transparent]`…)
 */
const THROUGH_VARIABLE = /^[([]/;

interface ColourUtility {
    token: string;
    property: string;
    /** The element it styles: '' for the element itself, else the variants that move it elsewhere */
    target: string;
    throughVariable: boolean;
}

/** The variants of a utility, one by one and without their colons or names */
function variantsOf(prefix: string): string[] {
    return [...prefix.matchAll(new RegExp(VARIANT, 'g'))].map((variant) =>
        variant[0].slice(0, -1).replace(/\/[\w-]+$/, '')
    );
}

function colourUtilities(literal: string): ColourUtility[] {
    return [...literal.matchAll(UTILITY)]
        .filter((match) => isColour(match[2] ?? '', match[3] ?? ''))
        .map((match) => ({
            token: match[0],
            property: (match[2] ?? '').startsWith('border') ? 'border' : (match[2] ?? ''),
            target: variantsOf(match[1] ?? '')
                .filter((variant) => OTHER_ELEMENT.test(variant))
                .join(':'),
            throughVariable: THROUGH_VARIABLE.test(match[3] ?? ''),
        }));
}

/** Every quoted string of a source: class attributes, bindings and class maps alike */
const QUOTED = /"[^"]*"|'[^'\n]*'|`[^`]*`/g;

/** A double-quoted Vue binding that holds quoted strings: `:class="[…]"`, `"{…}"`, `"a ? 'x' : 'y'"` */
function isBindingOfStrings(literal: string): boolean {
    return literal.startsWith('"') && /['`]/.test(literal);
}

/**
 * The class lists of a binding: every string outside a ternary is applied together (an array, an
 * object, the rest of the expression), and each branch of a ternary goes with them on its own. A
 * string right after `?` opens a branch and one right after `:` is its other branch; an object's
 * key is followed by `:`, never preceded, so it stays with the rest.
 */
function bindingLists(expression: string): string[] {
    const together: string[] = [];
    const ternaries: string[][] = [];
    let open: string[] | null = null;

    for (const match of expression.matchAll(QUOTED)) {
        const before = expression.slice(0, match.index).trimEnd().slice(-1);

        if (before === '?') {
            open = [match[0]];
            ternaries.push(open);
        } else if (before === ':' && open !== null && open.length === 1) {
            open.push(match[0]);
            open = null;
        } else if (before === ':') {
            ternaries.push([match[0]]);
        } else {
            together.push(match[0]);
        }
    }

    if (ternaries.length === 0) {
        return together.length === 0 ? [] : [together.join(' ')];
    }

    return ternaries.flatMap((branches) =>
        branches.map((branch) => [...together, branch].join(' '))
    );
}

/** The opening tags of a template, each from its `<` to the `>` that is outside the quotes */
function openingTags(source: string): { start: number; end: number }[] {
    const tags: { start: number; end: number }[] = [];
    const opening = /<[A-Za-z][\w.-]*/g;
    let found: RegExpExecArray | null;

    while ((found = opening.exec(source)) !== null) {
        let quote: string | null = null;
        let end = -1;

        for (let index = found.index + found[0].length; index < source.length; index++) {
            const character = source[index];

            if (quote !== null) {
                quote = character === quote ? null : quote;
            } else if (character === '"' || character === "'") {
                quote = character;
            } else if (character === '>') {
                end = index + 1;
                break;
            }
        }

        if (end === -1) {
            break;
        }

        tags.push({ start: found.index, end });
        opening.lastIndex = end;
    }

    return tags;
}

const STATIC_CLASS = /(?<=\s)class="([^"]*)"/;
const BOUND_CLASS = /(?<=\s)(?:v-bind)?:class="([^"]*)"/;

/**
 * The class lists of an element that has a `class` and a `:class`, which Vue applies together:
 * the plain classes go with every list of the binding. The source with both attributes taken out
 * of those elements comes back too, to read the rest as before
 */
function classAndBinding(source: string): { lists: string[]; rest: string } {
    const lists: string[] = [];
    let rest = '';
    let from = 0;

    for (const { start, end } of openingTags(source)) {
        const tag = source.slice(start, end);
        const plain = STATIC_CLASS.exec(tag)?.[1];
        const bound = BOUND_CLASS.exec(tag)?.[1];

        if (plain === undefined || bound === undefined) {
            continue;
        }

        const withBinding = bindingLists(bound).map((list) => `${plain} ${list}`);

        lists.push(...(withBinding.length === 0 ? [plain] : withBinding));
        rest +=
            source.slice(from, start) + tag.replace(STATIC_CLASS, ' ').replace(BOUND_CLASS, ' ');
        from = end;
    }

    return { lists, rest: rest + source.slice(from) };
}

/** The strings of a source that can hold a class list, a binding read as Vue applies it */
function classLists(source: string): string[] {
    const { lists, rest } = classAndBinding(source);

    return [
        ...lists,
        ...(rest.match(QUOTED) ?? []).flatMap((literal) =>
            isBindingOfStrings(literal) ? bindingLists(literal.slice(1, -1)) : [literal]
        ),
    ];
}

/**
 * The colours of a class list that the core could override: every one not written through the
 * variables, of a property whose colour the list sets more than once on the same element
 */
function coloursTheCoreCouldOverride(literal: string): string[] {
    const colours = colourUtilities(literal);
    const key = (colour: ColourUtility): string => `${colour.target}|${colour.property}`;
    const perProperty = new Map<string, number>();

    for (const colour of colours) {
        perProperty.set(key(colour), (perProperty.get(key(colour)) ?? 0) + 1);
    }

    return colours
        .filter((colour) => (perProperty.get(key(colour)) ?? 0) > 1 && !colour.throughVariable)
        .map((colour) => colour.token);
}

function offendersIn([path, source]: [string, string]): string[] {
    return classLists(source).flatMap((literal) =>
        coloursTheCoreCouldOverride(literal).map((token) => `${path}: ${token}`)
    );
}

describe('colours set together with a variant', () => {
    it('reads the module components and scripts', () => {
        const paths = Object.keys(SOURCES);

        expect(paths.some((path) => path.endsWith('.vue'))).toBe(true);
        expect(paths.some((path) => path.endsWith('.ts'))).toBe(true);
    });

    it('are all written through the variables, so the core never overrides them', () => {
        expect(Object.entries(SOURCES).flatMap(offendersIn)).toEqual([]);
    });

    it('catches palette colours next to a dark variant (#42)', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'rounded-full bg-primary-100 text-primary-800 dark:bg-(--color-primary-900) dark:text-(--color-primary-100)'"
            )
        ).toEqual(['bg-primary-100', 'text-primary-800']);
    });

    it('catches a semantic colour under a hover written through a variable', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'text-base-muted hover:text-(--color-primary-600) text-sm'"
            )
        ).toEqual(['text-base-muted']);
    });

    it('catches a palette variant next to other colours of the property, not only the plain one', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'text-(--x) hover:text-primary-600 dark:hover:text-(--color-primary-400)'"
            )
        ).toEqual(['hover:text-primary-600']);
        expect(
            coloursTheCoreCouldOverride("'hover:bg-primary-50 dark:hover:bg-primary-900'")
        ).toEqual(['hover:bg-primary-50', 'dark:hover:bg-primary-900']);
    });

    it('counts current, transparent and inherit as colours', () => {
        expect(
            coloursTheCoreCouldOverride("'border-transparent hover:border-(--color-primary-500)'")
        ).toEqual(['border-transparent']);
        expect(coloursTheCoreCouldOverride("'bg-(--color-surface) dark:bg-transparent'")).toEqual([
            'dark:bg-transparent',
        ]);
        expect(
            coloursTheCoreCouldOverride("'text-current hover:text-(--color-primary-600)'")
        ).toEqual(['text-current']);
        expect(
            coloursTheCoreCouldOverride("'fill-inherit group-hover:fill-(--color-primary-600)'")
        ).toEqual(['fill-inherit']);
        expect(
            coloursTheCoreCouldOverride(
                "'border-[transparent] hover:border-(--color-primary-500) text-[currentColor] focus:text-(--x)'"
            )
        ).toEqual([]);
    });

    it('reads variants with brackets, slashes and stars as variants, never as the plain colour', () => {
        for (const variant of [
            '[&_svg]:',
            'aria-[expanded=true]:',
            'data-[state=open]:',
            'group-hover/card:',
            '*:',
            'has-[:checked]:',
        ]) {
            const literal = `'${variant}text-(--color-text-muted) dark:${variant}text-primary-600'`;

            expect(colourUtilities(literal).map((colour) => colour.token)).toEqual([
                `${variant}text-(--color-text-muted)`,
                `dark:${variant}text-primary-600`,
            ]);
            expect(coloursTheCoreCouldOverride(literal)).toEqual([
                `dark:${variant}text-primary-600`,
            ]);
        }
    });

    it('reads a variant with nested brackets', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'has-[[data-x]]:text-(--color-text-muted) dark:has-[[data-x]]:text-primary-600'"
            )
        ).toEqual(['dark:has-[[data-x]]:text-primary-600']);
    });

    it('takes arbitrary selectors on the element itself as the element, not another one', () => {
        for (const variant of ['[&.is-active]:', '[.dark_&]:', '[@supports(display:grid)]:']) {
            expect(
                coloursTheCoreCouldOverride(
                    `'text-base-primary ${variant}text-(--color-primary-600)'`
                )
            ).toEqual(['text-base-primary']);
        }

        expect(coloursTheCoreCouldOverride("'text-base-primary [&>li]:text-primary-600'")).toEqual(
            []
        );
        expect(
            coloursTheCoreCouldOverride("'text-base-primary [&::marker]:text-primary-600'")
        ).toEqual([]);
    });

    it('counts the colours of another element apart from those of the element itself', () => {
        expect(
            coloursTheCoreCouldOverride("'border-0 bg-transparent p-0 backdrop:bg-neutral-900/60'")
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'text-base-primary placeholder:text-base-muted *:text-primary-600 [&_svg]:fill-primary-600'"
            )
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'[&_svg]:fill-primary-600 group-hover:[&_svg]:fill-(--color-primary-400)'"
            )
        ).toEqual(['[&_svg]:fill-primary-600']);
        expect(
            coloursTheCoreCouldOverride("'text-base-primary [&:hover]:text-(--color-primary-600)'")
        ).toEqual(['text-base-primary']);
    });

    it('takes the colour type hint as a variable form, and other hints as no colour', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'text-(color:--color-primary-800) dark:text-(color:--color-primary-100)'"
            )
        ).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-[color:var(--x)] hover:text-(--y)'")).toEqual([]);
        expect(colourUtilities("'text-(length:--size) bg-[image:var(--hero)]'")).toEqual([]);
    });

    it('reads each branch of a ternary binding as a list of its own', () => {
        expect(
            classLists(`:class="a ? 'text-red-600 dark:text-red-400' : 'text-base-primary'"`)
        ).toEqual(["'text-red-600 dark:text-red-400'", "'text-base-primary'"]);
        expect(
            classLists(`:class="['px-2 text-sm', a ? 'text-primary-600' : 'text-base-muted']"`)
        ).toEqual(["'px-2 text-sm' 'text-primary-600'", "'px-2 text-sm' 'text-base-muted'"]);
        expect(isBindingOfStrings(`'text-base-primary'`)).toBe(false);
    });

    it('reads an array binding as one list (#42 written as an array)', () => {
        const [list] = classLists(`:class="['text-primary-800', 'dark:text-primary-100']"`);

        expect(coloursTheCoreCouldOverride(list ?? '')).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads an object binding as one list (#42 written as an object)', () => {
        const [list] = classLists(
            `:class="{ 'text-primary-800': a, 'dark:text-primary-100': a, 'font-bold': b }"`
        );

        expect(coloursTheCoreCouldOverride(list ?? '')).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('leaves a size with a line height out of the colours', () => {
        expect(coloursTheCoreCouldOverride("'text-sm/6 text-base-secondary'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-[13px]/5 text-base-muted'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-2xl/8 text-base-primary'")).toEqual([]);
    });

    it('leaves background positions and repeats out of the colours', () => {
        expect(coloursTheCoreCouldOverride("'bg-top bg-(--x) dark:bg-surface'")).toEqual([
            'dark:bg-surface',
        ]);
        expect(coloursTheCoreCouldOverride("'bg-bottom-left bg-surface'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'bg-repeat-x bg-surface'")).toEqual([]);
    });

    it('leaves decoration styles and thickness out of the colours', () => {
        expect(coloursTheCoreCouldOverride("'decoration-wavy decoration-primary-600'")).toEqual([]);
        expect(
            coloursTheCoreCouldOverride("'decoration-from-font decoration-primary-600'")
        ).toEqual([]);
    });

    it('leaves border spacing out of the colours', () => {
        expect(coloursTheCoreCouldOverride("'border-spacing-2 border-default'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'border-spacing-x-4 border-default'")).toEqual([]);
    });

    it('leaves text shadows out of the text colour', () => {
        expect(coloursTheCoreCouldOverride("'text-shadow-lg text-base-primary'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-shadow-red-500 text-base-primary'")).toEqual([]);
    });

    it('reads an array binding over several lines as one list', () => {
        const [list] = classLists(`:class="[
                'rounded-full text-primary-800',
                'dark:text-primary-100',
            ]"`);

        expect(coloursTheCoreCouldOverride(list ?? '')).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads an object binding over several lines as one list', () => {
        const [list] = classLists(`:class="{
                'text-primary-800': highlighted,
                'dark:text-primary-100': highlighted,
            }"`);

        expect(coloursTheCoreCouldOverride(list ?? '')).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('recognises palette shades, with or without an opacity', () => {
        expect(
            colourUtilities(
                "'text-primary-800 bg-accent-50/40 border-neutral-200 ring-sky-500/[0.3] fill-rose-950'"
            ).map((colour) => colour.token)
        ).toEqual([
            'text-primary-800',
            'bg-accent-50/40',
            'border-neutral-200',
            'ring-sky-500/[0.3]',
            'fill-rose-950',
        ]);
    });

    it("recognises the colours of the core's theme", () => {
        expect(
            colourUtilities(
                "'bg-surface bg-muted text-base-primary text-base-muted border-default border-strong text-primary bg-success-bg text-error'"
            )
        ).toHaveLength(9);
    });

    it('recognises white, black and the keywords', () => {
        expect(
            colourUtilities("'bg-white text-black/60 fill-current border-transparent bg-inherit'")
        ).toHaveLength(5);
    });

    it('recognises the variable and arbitrary colour forms', () => {
        expect(
            colourUtilities(
                "'text-(--x) text-(color:--x) bg-[color:var(--x)] bg-[var(--x)] text-[--theme(--color-red-700)] bg-[#1e293b] text-[rgb(0_0_0)] border-[oklch(0.7_0.1_200)] text-[currentColor]'"
            )
        ).toHaveLength(9);
    });

    it('takes a border side as the border and the ring offset as a property of its own', () => {
        expect(
            coloursTheCoreCouldOverride("'border-t-primary-500 dark:border-(--color-primary-400)'")
        ).toEqual(['border-t-primary-500']);
        expect(
            coloursTheCoreCouldOverride("'ring-primary-500 ring-offset-2 ring-offset-surface'")
        ).toEqual([]);
    });

    it('leaves offsets and arbitrary widths out of the colours', () => {
        expect(coloursTheCoreCouldOverride("'outline-offset-[3px] outline-primary-500'")).toEqual(
            []
        );
        expect(coloursTheCoreCouldOverride("'border-l-[3px] border-default'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'border-[thin] border-default'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'divide-x-reverse divide-default'")).toEqual([]);
    });

    it('leaves the gradients of Tailwind 4 out of the colours', () => {
        for (const gradient of [
            'bg-radial',
            'bg-radial-[at_25%_25%]',
            'bg-conic-180',
            'bg-linear-(--x)',
            'bg-linear-[25deg,red_5%,yellow_60%]',
        ]) {
            expect(coloursTheCoreCouldOverride(`'${gradient} bg-surface'`)).toEqual([]);
        }
    });

    it('leaves background sizes, positions, blends and images out of the colours', () => {
        for (const background of [
            'bg-size-[200px_100px]',
            'bg-position-[center_top]',
            'bg-blend-multiply',
            'bg-[url(/hero.png)]',
        ]) {
            expect(coloursTheCoreCouldOverride(`'${background} bg-surface'`)).toEqual([]);
        }
    });

    it('leaves arbitrary font sizes out of the colours', () => {
        expect(
            coloursTheCoreCouldOverride("'text-[clamp(1rem,2vw,1.5rem)] text-base-primary'")
        ).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-[.875rem] text-base-primary'")).toEqual([]);
    });

    it('lets the variable forms, sizes and a single colour per property through', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'bg-(--color-primary-100) text-(--color-primary-800) dark:bg-(--color-primary-900) dark:text-(--color-primary-100)'"
            )
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'text-primary-800 text-sm border-2 sm:text-lg md:border-0'"
            )
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride("'text-base-muted focus:outline-none focus-visible:ring-2'")
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride("'text-base-primary focus-visible:ring-primary-500'")
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'text-[var(--color-primary-link)] hover:underline dark:text-(--color-primary-400)'"
            )
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'text-[--theme(--color-red-700)] dark:text-[--theme(--color-red-400)]/80'"
            )
        ).toEqual([]);
    });

    it('reads the class and the :class of one element together (#42 in Vue)', () => {
        const lists = classLists(
            `<span class="text-primary-800" :class="{ 'dark:text-primary-100': active }">x</span>`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads the plain classes with every branch of the :class ternary', () => {
        const lists = classLists(
            `<span class="rounded text-primary-800" :class="a ? 'dark:text-primary-100' : 'text-base-muted'">x</span>`
        );

        expect(lists.map(coloursTheCoreCouldOverride)).toEqual([
            ['text-primary-800', 'dark:text-primary-100'],
            ['text-primary-800', 'text-base-muted'],
        ]);
    });

    it('reads a :class array over several lines with the class of its element', () => {
        const lists = classLists(`<li
            class="text-primary-800"
            :class="[
                'px-2',
                { 'dark:text-primary-100': a > b },
            ]"
        >x</li>`);

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads v-bind:class like :class', () => {
        const lists = classLists(
            `<span class="text-primary-800" v-bind:class="{ 'dark:text-primary-100': a }">x</span>`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads a :class written before the class', () => {
        const lists = classLists(
            `<span :class="{ 'dark:text-primary-100': a }" class="text-primary-800">x</span>`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('keeps the plain class of an element whose :class has no strings', () => {
        const lists = classLists(
            `<span class="text-primary-800 dark:text-primary-100" :class="cls">x</span>`
        );

        expect(lists).toEqual(['text-primary-800 dark:text-primary-100']);
        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('does not mix the class of one element with the :class of another', () => {
        const lists = classLists(
            `<a class="text-primary-800">x</a><b :class="{ 'dark:text-primary-100': a }">y</b>`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([]);
    });

    it('lets a class and a :class through when they use the variables', () => {
        const lists = classLists(
            `<span class="text-(--color-primary-800)" :class="{ 'dark:text-(--color-primary-100)': a }">x</span>`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([]);
    });

    it('catches #42 inside a branch of a ternary', () => {
        const lists = classLists(
            `:class="a ? 'text-primary-800 dark:text-primary-100' : 'text-base-muted'"`
        );

        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('reads a ternary over several lines, branch by branch', () => {
        const lists = classLists(`:class="
                a
                    ? 'text-primary-800 dark:text-primary-100'
                    : 'text-base-muted'
            "`);

        expect(lists).toHaveLength(2);
        expect(lists.flatMap(coloursTheCoreCouldOverride)).toEqual([
            'text-primary-800',
            'dark:text-primary-100',
        ]);
    });

    it('takes the colours of shadows as properties of their own', () => {
        for (const property of [
            'shadow',
            'inset-shadow',
            'inset-ring',
            'text-shadow',
            'drop-shadow',
        ]) {
            expect(
                coloursTheCoreCouldOverride(
                    `'${property}-primary-500 dark:${property}-neutral-900'`
                )
            ).toEqual([`${property}-primary-500`, `dark:${property}-neutral-900`]);
            expect(
                coloursTheCoreCouldOverride(
                    `'${property}-primary-500 dark:${property}-(color:--color-neutral-900)'`
                )
            ).toEqual([`${property}-primary-500`]);
        }

        expect(
            coloursTheCoreCouldOverride("'shadow-depth dark:shadow-(color:--color-depth-strong)'")
        ).toEqual(['shadow-depth']);
    });

    it('takes a variable without a type on a shadow as the whole shadow, not its colour', () => {
        for (const property of ['shadow', 'inset-shadow', 'drop-shadow', 'text-shadow']) {
            for (const untyped of ['(--x)', '[var(--x)]', '[--theme(--color-red-700)]']) {
                expect(
                    coloursTheCoreCouldOverride(`'${property}-${untyped} ${property}-primary-500'`)
                ).toEqual([]);
            }
        }

        expect(
            coloursTheCoreCouldOverride("'shadow-(--card-shadow) shadow-primary-500/40'")
        ).toEqual([]);
        expect(
            coloursTheCoreCouldOverride(
                "'shadow-(color:--x) shadow-[color:var(--y)] shadow-primary-500'"
            )
        ).toEqual(['shadow-primary-500']);
        expect(coloursTheCoreCouldOverride("'inset-ring-(--x) inset-ring-primary-500'")).toEqual([
            'inset-ring-primary-500',
        ]);
    });

    it('keeps the colour of a shadow apart from its size and from the other colours', () => {
        expect(coloursTheCoreCouldOverride("'shadow-lg shadow-primary-500/40'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'shadow-md inset-shadow-sm drop-shadow-lg'")).toEqual(
            []
        );
        expect(
            coloursTheCoreCouldOverride(
                "'text-base-primary shadow-primary-500 inset-shadow-red-500 text-shadow-red-500 drop-shadow-red-500 ring-primary-500 inset-ring-primary-500'"
            )
        ).toEqual([]);
    });

    it('counts fill-none and stroke-none against the other fills and strokes', () => {
        expect(coloursTheCoreCouldOverride("'fill-none group-hover:fill-primary-600'")).toEqual([
            'fill-none',
            'group-hover:fill-primary-600',
        ]);
        expect(coloursTheCoreCouldOverride("'stroke-primary-600 dark:stroke-none'")).toEqual([
            'stroke-primary-600',
            'dark:stroke-none',
        ]);
        expect(
            coloursTheCoreCouldOverride("'fill-none group-hover:fill-(--color-primary-600)'")
        ).toEqual(['fill-none']);
        expect(coloursTheCoreCouldOverride("'fill-[none] group-hover:fill-primary-600'")).toEqual([
            'group-hover:fill-primary-600',
        ]);
        expect(coloursTheCoreCouldOverride("'stroke-primary-600 dark:stroke-[none]'")).toEqual([
            'stroke-primary-600',
        ]);
        expect(coloursTheCoreCouldOverride("'outline-none border-none bg-none'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'outline-none outline-primary-500 bg-none'")).toEqual(
            []
        );
    });

    it('recognises named colours in arbitrary values', () => {
        expect(
            coloursTheCoreCouldOverride("'bg-[red] dark:bg-[rebeccapurple] hover:bg-(--x)'")
        ).toEqual([]);
        expect(coloursTheCoreCouldOverride("'bg-surface dark:bg-[red]'")).toEqual(['bg-surface']);
        expect(coloursTheCoreCouldOverride("'bg-[auto] bg-[center] bg-surface'")).toEqual([]);
    });

    it('takes any fallback of a variable in parentheses as the colour type', () => {
        expect(
            coloursTheCoreCouldOverride("'text-(--x,red) dark:text-(--x,#fff) text-base-primary'")
        ).toEqual(['text-base-primary']);
        expect(coloursTheCoreCouldOverride("'text-(--size,1rem) text-base-primary'")).toEqual([
            'text-base-primary',
        ]);
        expect(coloursTheCoreCouldOverride("'bg-(--x,rgb(0_0_0)) bg-surface'")).toEqual([
            'bg-surface',
        ]);
    });

    it('takes any fallback of var() in brackets as the colour type', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'text-[var(--x,red)] dark:text-[var(--x,_blue)] text-base-primary'"
            )
        ).toEqual(['text-base-primary']);
        expect(coloursTheCoreCouldOverride("'bg-[var(--y,rgb(0_0_0))] bg-surface'")).toEqual([
            'bg-surface',
        ]);
        expect(coloursTheCoreCouldOverride("'text-[var(--size,1rem)] text-base-primary'")).toEqual([
            'text-base-primary',
        ]);
    });

    it('recognises current colour in lower case and with a mixed case', () => {
        expect(coloursTheCoreCouldOverride("'text-[currentcolor] hover:text-(--x)'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-[CurrentColor] hover:text-(--x)'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'text-current hover:text-base-primary'")).toEqual([
            'text-current',
            'hover:text-base-primary',
        ]);
    });

    it('recognises the ! suffix', () => {
        expect(coloursTheCoreCouldOverride("'text-primary-800! dark:text-primary-100!'")).toEqual([
            'text-primary-800!',
            'dark:text-primary-100!',
        ]);
        expect(
            coloursTheCoreCouldOverride("'text-primary-800! dark:text-(--color-primary-100)!'")
        ).toEqual(['text-primary-800!']);
    });

    it('knows the colours of the core and nothing from :root that makes no class', () => {
        expect(
            colourUtilities("'text-tooltip-secondary bg-tooltip ring-tooltip shadow-depth'")
        ).toHaveLength(4);
        expect(
            colourUtilities(
                "'text-primary-link bg-focus-ring border-focus-ring-offset bg-border-strong bg-secondary-hover text-primary-hover'"
            )
        ).toEqual([]);
        expect(colourUtilities("'border-default border-strong border-primary'")).toHaveLength(3);
    });

    it('leaves outline offsets, linear gradients, background positions and typed widths out', () => {
        expect(coloursTheCoreCouldOverride("'outline-offset-(--x) outline-primary-500'")).toEqual(
            []
        );
        expect(
            coloursTheCoreCouldOverride("'bg-linear-to-r bg-linear-to-r/oklch bg-surface'")
        ).toEqual([]);
        expect(coloursTheCoreCouldOverride("'bg-position-(--x) bg-surface'")).toEqual([]);
        expect(coloursTheCoreCouldOverride("'border-t-(length:--x) border-default'")).toEqual([]);
    });

    it('catches two ring offsets of the same element', () => {
        expect(
            coloursTheCoreCouldOverride(
                "'ring-offset-surface dark:ring-offset-neutral-900 ring-offset-2'"
            )
        ).toEqual(['ring-offset-surface', 'dark:ring-offset-neutral-900']);
    });
});
