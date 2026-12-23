import { afterEach, describe, expect, test } from "vitest";
import { applyUrlBase, setUrlBase } from "../workbench/resources/js/wayfinder";
import { fixedDomain } from "../workbench/resources/js/wayfinder/App/Http/Controllers/DomainController";
import { index, show } from "../workbench/resources/js/wayfinder/App/Http/Controllers/PostController";
import { home } from "../workbench/resources/js/wayfinder/routes";

describe("setUrlBase", () => {
    afterEach(() => setUrlBase(""));

    test("does nothing until it is set", () => {
        expect(show.url(1)).toBe("/posts/1");
    });

    test("makes every URL absolute", () => {
        setUrlBase("https://shop.test/");

        expect(home.url()).toBe("https://shop.test");
        expect(show(1).url).toBe("https://shop.test/posts/1");
        expect(show.form(1).action).toBe("https://shop.test/posts/1");
        expect(index.url({ query: { page: 2 } })).toBe(
            "https://shop.test/posts?page=2",
        );
    });

    test("accepts a path, with or without a leading slash, or a function", () => {
        setUrlBase("site-a");
        expect(show.url(1)).toBe("/site-a/posts/1");

        setUrlBase(() => "/site-b");
        expect(show.url(1)).toBe("/site-b/posts/1");
    });

    test("keeps the base when optional parameters leave no path", () => {
        setUrlBase("/site-a");

        expect(applyUrlBase("")).toBe("/site-a");
    });

    test("leaves a route with its own domain alone", () => {
        const url = fixedDomain.url({ param: "a" });
        setUrlBase("https://shop.test");

        expect(fixedDomain.url({ param: "a" })).toBe(url);
    });
});
