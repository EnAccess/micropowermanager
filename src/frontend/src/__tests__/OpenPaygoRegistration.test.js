import fs from "fs"
import path from "path"
import vm from "vm"

import VeeValidate from "vee-validate"
import Vue from "vue"

const componentSource = fs.readFileSync(
  path.join(
    __dirname,
    "../plugins/openpaygo-vending/modules/Registration/Registration.vue",
  ),
  "utf8",
)
const componentScript = componentSource
  .match(/<script>([\s\S]*?)<\/script>/)[1]
  .replace(/^import .*\n/gm, "")
  .replace("export default", "module.exports =")
const componentContext = {
  module: { exports: {} },
  notify: {},
  ApplianceManufacturerFields: { render: () => null },
  OpenPaygoVendingService: function () {},
  Widget: {},
}
vm.runInNewContext(componentScript, componentContext)
const registrationPage = componentContext.module.exports

function operatorForm() {
  const form = {
    ...registrationPage.methods,
    $tc: (key) => key,
    alertNotify: jest.fn(),
    loading: false,
    registration: {
      serialNumber: "MPMREGISTER01",
      applianceId: 5,
      manufacturerId: 3,
      secretKey: "0123456789abcdef0123456789abcdef",
      startingCode: "728",
      tokenCount: "0",
      timeDivider: "1",
    },
    openPaygoVendingService: {
      registerDevice: jest.fn().mockResolvedValue({ id: 1 }),
    },
  }
  return form
}

describe("OpenPAYGO registration", () => {
  it("keeps its field errors separate from MPM's global VeeValidate bag", () => {
    Vue.use(VeeValidate)
    const warnings = []
    const previousWarningHandler = Vue.config.warnHandler
    Vue.config.warnHandler = (message) => warnings.push(message)
    const form = new Vue(registrationPage)
    try {
      form.$tc = (key) => key
      expect(form.validateRegistration()).toBe(false)
      expect(form.validationErrors.serialNumber).toBeTruthy()
      expect(typeof form.errors.has).toBe("function")
      expect(warnings).toEqual([])
    } finally {
      form.$destroy()
      Vue.config.warnHandler = previousWarningHandler
    }
  })

  it("accepts a zero initial counter and converts provisioning numbers", async () => {
    const form = operatorForm()
    await form.register()
    expect(form.openPaygoVendingService.registerDevice).toHaveBeenCalledWith(
      expect.objectContaining({
        startingCode: 728,
        tokenCount: 0,
        timeDivider: 1,
      }),
    )
  })

  it.each([
    ["serialNumber", "short"],
    ["applianceId", null],
    ["manufacturerId", null],
    ["secretKey", "not-a-device-key"],
    ["startingCode", "0"],
    ["startingCode", "1000000000"],
    ["startingCode", "   "],
    ["tokenCount", "-1"],
    ["tokenCount", "65534"],
    ["tokenCount", null],
    ["timeDivider", "0"],
    ["timeDivider", "256"],
    ["timeDivider", "1.5"],
  ])("blocks invalid %s (%s) before sending the key", async (field, value) => {
    const form = operatorForm()
    form.registration[field] = value
    await form.register()
    expect(form.validationErrors[field]).toBeTruthy()
    expect(form.openPaygoVendingService.registerDevice).not.toHaveBeenCalled()
  })

  it("clears the form, including the secret, after a successful registration", async () => {
    const form = operatorForm()
    await form.register()
    expect(form.registration.secretKey).toBe("")
    expect(form.registration.serialNumber).toBe("")
    expect(form.alertNotify).toHaveBeenCalledWith(
      "success",
      "phrases.openPaygoRegistered",
    )
    expect(form.loading).toBe(false)
  })

  it("clears the secret when the page is left", () => {
    const form = operatorForm()
    registrationPage.beforeDestroy.call(form)
    expect(form.registration.secretKey).toBe("")
  })

  it("shows a duplicate serial error and leaves the form available for correction", async () => {
    const form = operatorForm()
    form.openPaygoVendingService.registerDevice.mockRejectedValue({
      message: "The serial number has already been taken.",
    })
    await form.register()
    expect(form.alertNotify).toHaveBeenCalledWith(
      "error",
      "The serial number has already been taken.",
    )
    expect(form.registration.secretKey).not.toBe("")
    expect(form.loading).toBe(false)
  })
})
