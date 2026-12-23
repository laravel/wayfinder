import { describe, expect, it, test } from "vitest";
import {
    locale,
    manyOptional,
    optional,
} from "../workbench/resources/js/wayfinder/App/Http/Controllers/OptionalController";

import { landing } from "../workbench/resources/js/wayfinder/routes";

describe("optional", async () => {
    test("url", () => {
        expect(optional.url()).toBe("/optional");
        expect(optional.url({ parameter: "xxxx" })).toBe("/optional/xxxx");
    });

    test("definition", () => {
        expect(optional.definition.url).toBe("/optional/{parameter?}");
    });
});

test("keeps the slash when an optional parameter is the whole path", () => {
    expect(landing.url()).toBe("/");
    expect(landing.url({ locale: "en" })).toBe("/en");
    expect(landing.url(undefined, { query: { a: 1 } })).toBe("/?a=1");
});

test("url supports falsy optional values", () => {
    expect(manyOptional.url({ one: 0, two: 2 })).toBe("/many-optional/0/2");
    expect(manyOptional.url({ one: 0 })).toBe("/many-optional/0");
});

describe("manyOptional", async () => {
    test("url", () => {
        expect(manyOptional.url()).toBe("/many-optional");
        expect(manyOptional.url({ one: "1" })).toBe("/many-optional/1");
        expect(manyOptional.url({ one: "1", two: "2" })).toBe(
            "/many-optional/1/2",
        );
        expect(manyOptional.url({ one: "1", two: "2", three: "3" })).toBe(
            "/many-optional/1/2/3",
        );
    });

    it("throws an error when passing optional parameters with missing optional parameters before", () => {
        expect(() => manyOptional.url({ two: "2" })).toThrow();
        expect(() => manyOptional.url({ three: "3" })).toThrow();
        expect(() => manyOptional.url({ two: "2", three: "3" })).toThrow();
    });

    test("definition", () => {
        expect(manyOptional.definition.url).toBe(
            "/many-optional/{one?}/{two?}/{three?}",
        );
    });
});

describe("locale", async () => {
    test("url", () => {
        expect(locale.url()).toBe("/");
        expect(locale.url({ locale: "en" })).toBe("/en");
    });
});
