import { describe, expectTypeOf, test } from "vitest";
import type { RequestOf, ResponseOf } from "../workbench/resources/js/wayfinder";
import type { status } from "../workbench/resources/js/wayfinder/App/Http/Controllers/ApiController";
import type { store } from "../workbench/resources/js/wayfinder/App/Http/Controllers/PostController";
import type { show as showStatus } from "../workbench/resources/js/wayfinder/routes/statuses";
import type { App } from "../workbench/resources/js/wayfinder/types";

describe("RequestOf and ResponseOf", () => {
    test("read the request type from a route, its verbs and its form", () => {
        type Request = App.Http.Controllers.PostController.Store.Request;

        expectTypeOf<RequestOf<typeof store>>().toEqualTypeOf<Request>();
        expectTypeOf<RequestOf<typeof store.post>>().toEqualTypeOf<Request>();
        expectTypeOf<RequestOf<typeof store.form>>().toEqualTypeOf<Request>();
    });

    test("read the response type from a route or from what it returns", () => {
        type Response = App.Http.Controllers.ApiController.Status.Response;

        expectTypeOf<ResponseOf<typeof status>>().toEqualTypeOf<Response>();
        expectTypeOf<ResponseOf<ReturnType<typeof status>>>().toEqualTypeOf<Response>();
    });

    test("read the response type of a closure", () => {
        expectTypeOf<ResponseOf<typeof showStatus>>().toEqualTypeOf<{
            status: App.Enums.OrderStatus;
        }>();
    });

    test("have no answer for something that isn't a route", () => {
        expectTypeOf<ResponseOf<string>>().toEqualTypeOf<never>();
    });
});

describe("a route bound to an enum", () => {
    test("only accepts the enum's values", () => {
        expectTypeOf<"pending">().toExtend<Parameters<typeof showStatus>[0]>();
        expectTypeOf<"lost">().not.toExtend<Parameters<typeof showStatus>[0]>();
    });
});
