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
 * `text-[--theme(--color-red-700)]`): the core never ships those classes, so they all live in
 * the module's layer and the one that should win does. The keywords `current`, `transparent` and
 * `inherit` are colours too; no variable holds them, so they are written as arbitrary values
 * (`border-[transparent]`, `text-[currentColor]`, `bg-[inherit]`), which the core never ships
 * either. A single colour class of a property has nothing of the module's to beat and is free.
 *
 * Classes compete only on the same element: a variant that styles another one (a pseudo-element
 * such as `backdrop:` or `placeholder:`, the children with `*:` or `**:`, a descendant with
 * `[&_svg]:` or `[&>li]:`) is counted apart, with the other classes that style that same element.
 * An arbitrary selector without a combinator after `&` (`[&.is-active]:`, `[.dark_&]:`,
 * `[@supports(display:grid)]:`) styles the element itself.
 *
 * Every quoted string is a class list of its own. A double-quoted attribute that holds quoted
 * strings is a Vue binding: an array or an object (`:class="['x', 'y']"`, `:class="{ 'x': a }"`)
 * applies all of them at once, so its strings are read as one list, while each branch of a
 * ternary (`:class="a ? 'x' : 'y'"`) is a list of its own, with the strings outside the ternary.
 *
 * Limits: a colour in one string and another of the same property in another source string (a
 * constant, a computed name, a template literal with `${…}` read whole) go unseen or are read
 * together; the rule is kept by hand there. Telling another element apart from the element itself
 * goes by the combinators after `&`, so an underscore inside an attribute value
 * (`[&[data-x=a_b]]:`) reads as a descendant. Brackets nest one level (`has-[[data-x]]:`).
 */

/** Every component and script of the module, as text */
const SOURCES = import.meta.glob<string>('../../resources/js/**/*.{vue,ts}', {
    query: '?raw',
    import: 'default',
    eager: true,
});

const COLOUR_PROPERTY =
    'bg|text|border|ring|fill|stroke|divide|outline|from|to|via|decoration|placeholder|caret|accent';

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

/** A utility, with its variants, that sets one of those properties */
const UTILITY = new RegExp(
    `(?<![\\w(\\-\\[/*:\\]])((?:${VARIANT})*)(${COLOUR_PROPERTY})-([^\\s'"\`]+)`,
    'g'
);

/**
 * Values of those prefixes that are not colours: sizes (with a line height too, `text-sm/6`,
 * `text-[13px]/5`), widths, alignment, positions, repeats, styles, `border-spacing-…`,
 * `text-shadow-…`, and values whose type hint is not a colour (`text-(length:--x)`,
 * `bg-[image:var(--x)]`)
 */
const NOT_A_COLOUR =
    /^(?:(?:xs|sm|base|lg|\d?xl|\[\d[^\]]*\])\/\S+|top|bottom|(?:top|bottom)-(?:left|right)|(?:left|right)-(?:top|bottom)|repeat-[a-z]+|wavy|from-font|spacing-.+|shadow(?:-.*)?|xs|sm|base|lg|xl|\d?xl|left|right|center|justify|start|end|ellipsis|clip|wrap|nowrap|balance|pretty|\d+(?:\.\d+)?|[xytrbl]|[xytrbl]-\d+|[xytrbl]-0|s|e|s-\d+|e-\d+|solid|dashed|dotted|double|none|hidden|collapse|separate|inset|offset-\d+|offset-[a-z]+|cover|contain|auto|fixed|local|scroll|repeat|no-repeat|clip-[a-z]+|origin-[a-z]+|gradient-to-[a-z]+|linear-[a-z0-9-]+|underline|overline|line-through|no-underline|\d+%|\[\d[^\]]*\]|[([](?!color:)[a-z-]+:.*)$/;

/**
 * The forms the core never ships: a variable (`(--x)`, `(color:--x)`, `[var(--x)]`,
 * `[color:var(--x)]`), the palette with a fallback (`[--theme(…)]`), or a keyword as an arbitrary
 * value (`[transparent]`, `[currentColor]`, `[inherit]`); an opacity modifier may follow
 */
const THROUGH_VARIABLE =
    /^(?:\((?:color:)?--|\[(?:color:)?var\(--|\[--theme\(|\[(?:transparent|currentColor|inherit)\](?:\/|$))/;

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
        .filter((match) => !NOT_A_COLOUR.test(match[3] ?? ''))
        .map((match) => ({
            token: match[0],
            property: match[2] ?? '',
            target: variantsOf(match[1] ?? '')
                .filter((variant) => OTHER_ELEMENT.test(variant))
                .join(':'),
            throughVariable: THROUGH_VARIABLE.test(match[3] ?? ''),
        }));
}

/** Every quoted string of a source: class attributes, bindings and class maps alike */
const QUOTED = /"[^"\n]*"|'[^'\n]*'|`[^`]*`/g;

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

/** The strings of a source that can hold a class list, a binding read as Vue applies it */
function classLists(source: string): string[] {
    return (source.match(QUOTED) ?? []).flatMap((literal) =>
        isBindingOfStrings(literal) ? bindingLists(literal.slice(1, -1)) : [literal]
    );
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
});
