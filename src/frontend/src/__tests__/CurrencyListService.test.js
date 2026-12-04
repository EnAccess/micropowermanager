jest.mock("../repositories/CurrencyRepository.js", () => ({}))
import { CurrencyListService } from "../services/CurrencyListService.js"

describe("CurrencyListService #listedCurrencyCode", () => {
  const currencyListService = new CurrencyListService()
  currencyListService.updateList({
    NGN: { symbol: "₦" },
    USD: { symbol: "$" },
  })

  it("returns the currency code when it is in the currency list", () => {
    expect(currencyListService.listedCurrencyCode("NGN")).toEqual("NGN")
  })

  it("returns null when the currency is not in the currency list", () => {
    expect(currencyListService.listedCurrencyCode("KES")).toBeNull()
  })

  it("returns null when the country has no currency", () => {
    expect(currencyListService.listedCurrencyCode(null)).toBeNull()
  })
})
