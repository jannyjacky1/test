<?php

namespace App\Tests\Service\Cart;

use App\Entity\Catalog\Category;
use App\Entity\Catalog\CategoryInterface;
use App\Entity\Catalog\Product;
use App\Entity\Delivery\DeliveryMethod;
use App\Entity\Organization\Organization;
use App\Entity\Promotion\AuthorizedDiscountPromotion;
use App\Entity\Promotion\CategoryDiscountPromotion;
use App\Entity\Promotion\GiftPromotion;
use App\Entity\Promotion\PromoCodePromotion;
use App\Entity\Promotion\PromotionInterface;
use App\Repository\PromotionRepository;
use App\Security\ApiUser;
use App\Service\Cart\Cart;
use App\Service\Cart\CartCalculator;
use App\Service\Cart\CartItem;
use App\Service\Promotion\PromotionService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

final class CartCalculatorTest extends TestCase
{
    private const CART_DATE = '2026-12-09 12:00:00';

    private PromotionRepository&MockObject $promotionRepository;
    private CartCalculator $calculator;

    protected function setUp(): void
    {
        $this->promotionRepository = $this->createMock(PromotionRepository::class);
        $this->calculator = new CartCalculator(new PromotionService($this->promotionRepository));
    }

    public function testCategoryDiscountPromotionIsApplied(): void
    {
        $category = $this->createCategory('protein');
        $product = $this->createProduct(1000, [$category]);
        $promotion = (new CategoryDiscountPromotion())->setDiscount(15);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findByCategoryRecursively')
            ->with($category, $this->createDate())
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));

        $this->assertSame(15, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(850, $calculated->getItems()[0]->getUnitPriceWithDiscount());
        $this->assertSame(850, $calculated->getItemsPriceWithDiscount());
    }

    public function testPromoCodePromotionIsApplied(): void
    {
        $product = $this->createProduct(1000);
        $promotion = (new PromoCodePromotion())
            ->setDiscount(10)
            ->setMinimumAmount(0);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findByPromoCode')
            ->with('WINTER10')
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate(
            $this->createCart([new CartItem($product, 1)], promoCode: 'WINTER10'),
        );

        $this->assertSame(10, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(900, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    public function testAuthorizedDiscountPromotionIsApplied(): void
    {
        $product = $this->createProduct(1000);
        $promotion = (new AuthorizedDiscountPromotion())->setDiscount(7);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findAuthorized')
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate(
            $this->createCart([new CartItem($product, 1)], user: new ApiUser()),
        );

        $this->assertSame(7, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(930, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    public function testGiftPromotionAddsFreeProduct(): void
    {
        $product = $this->createProduct(1000);
        $giftProduct = $this->createProduct(500);
        $promotion = (new GiftPromotion())
            ->setDiscount(0)
            ->setMinimumAmount(0)
            ->setProduct($giftProduct);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findGiftByPrice')
            ->with(1000)
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));
        $items = $calculated->getItems();

        $this->assertCount(2, $items);
        $this->assertSame($giftProduct, $items[1]->getProduct());
        $this->assertSame(100, $items[1]->getDiscount());
        $this->assertSame(0, $items[1]->getUnitPriceWithDiscount());
        $this->assertSame(0, $items[1]->getTotalPriceWithDiscount());
    }

    public function testCategoryPromotionIsNotAppliedForInactiveCategory(): void
    {
        $category = $this->createCategory('protein', active: false);
        $product = $this->createProduct(1000, [$category]);

        $this->promotionRepository
            ->expects($this->never())
            ->method('findByCategoryRecursively');

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));

        $this->assertSame(0, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(1000, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    public function testCategoryPromotionIsNotAppliedWhenDatesDoNotMatch(): void
    {
        $category = $this->createCategory('protein');
        $product = $this->createProduct(1000, [$category]);
        $promotion = (new CategoryDiscountPromotion())
            ->setDiscount(15)
            ->setDateFrom(new \DateTimeImmutable('2026-01-01'))
            ->setDateTo(new \DateTimeImmutable('2026-01-31'));

        $this->promotionRepository
            ->expects($this->once())
            ->method('findByCategoryRecursively')
            ->with($category, $this->createDate())
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));

        $this->assertSame(0, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(1000, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    public function testPromoCodeIsNotAppliedWhenDatesDoNotMatch(): void
    {
        $product = $this->createProduct(1000);
        $promotion = (new PromoCodePromotion())
            ->setDiscount(10)
            ->setMinimumAmount(0)
            ->setDateFrom(new \DateTimeImmutable('2026-01-01'))
            ->setDateTo(new \DateTimeImmutable('2026-01-31'));

        $this->promotionRepository
            ->expects($this->once())
            ->method('findByPromoCode')
            ->with('WINTER10')
            ->willReturn($promotion);

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Промокод не подходит по датам');

        $this->calculator->calculate(
            $this->createCart([new CartItem($product, 1)], promoCode: 'WINTER10'),
        );
    }

    public function testPromoCodeIsNotAppliedWhenCartAmountDoesNotMatch(): void
    {
        $product = $this->createProduct(1000);
        $promotion = (new PromoCodePromotion())
            ->setDiscount(10)
            ->setMinimumAmount(3000);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findByPromoCode')
            ->with('WINTER10')
            ->willReturn($promotion);

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Промокод не подходит по стоимости корзины');

        $this->calculator->calculate(
            $this->createCart([new CartItem($product, 1)], promoCode: 'WINTER10'),
        );
    }

    public function testGiftIsNotAddedWhenCartAmountDoesNotMatch(): void
    {
        $product = $this->createProduct(1000);
        $giftProduct = $this->createProduct(500);
        $promotion = (new GiftPromotion())
            ->setDiscount(0)
            ->setMinimumAmount(5000)
            ->setProduct($giftProduct);

        $this->promotionRepository
            ->expects($this->once())
            ->method('findGiftByPrice')
            ->with(1000)
            ->willReturn($promotion);

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));

        $this->assertCount(1, $calculated->getItems());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testMostBeneficialCategoryPromotionIsSelected(): void
    {
        $categoryA = $this->createCategory('protein');
        $categoryB = $this->createCategory('merch');
        $product = $this->createProduct(1000, [$categoryA, $categoryB]);

        $this->promotionRepository
            ->method('findByCategoryRecursively')
            ->willReturnCallback(static function (CategoryInterface $category, \DateTimeImmutable $date): ?PromotionInterface {
                return match ($category->getName()) {
                    'protein' => (new CategoryDiscountPromotion())->setDiscount(10),
                    'merch' => (new CategoryDiscountPromotion())->setDiscount(20),
                    default => null,
                };
            });

        $calculated = $this->calculator->calculate($this->createCart([new CartItem($product, 1)]));

        $this->assertSame(20, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(800, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testPromoCodeAndAuthorizedDiscountAreNotAppliedToCategoryPromotionProducts(): void
    {
        $category = $this->createCategory('protein');
        $categoryProduct = $this->createProduct(1000, [$category]);
        $regularProduct = $this->createProduct(1000);

        $this->promotionRepository
            ->method('findByCategoryRecursively')
            ->willReturnCallback(static fn (CategoryInterface $category, \DateTimeImmutable $date): ?PromotionInterface => (new CategoryDiscountPromotion())->setDiscount(15));
        $this->promotionRepository
            ->method('findByPromoCode')
            ->willReturn((new PromoCodePromotion())->setDiscount(10)->setMinimumAmount(0));
        $this->promotionRepository
            ->method('findAuthorized')
            ->willReturn((new AuthorizedDiscountPromotion())->setDiscount(5));

        $calculated = $this->calculator->calculate($this->createCart(
            [new CartItem($categoryProduct, 1), new CartItem($regularProduct, 1)],
            promoCode: 'WINTER10',
            user: new ApiUser(),
        ));

        $this->assertSame(15, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(850, $calculated->getItems()[0]->getUnitPriceWithDiscount());
        $this->assertSame(10, $calculated->getItems()[1]->getDiscount());
        $this->assertSame(900, $calculated->getItems()[1]->getUnitPriceWithDiscount());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testAuthorizedDiscountIsNotAppliedWhenPromoCodeIsApplied(): void
    {
        $product = $this->createProduct(1000);

        $this->promotionRepository
            ->method('findByPromoCode')
            ->willReturn((new PromoCodePromotion())->setDiscount(10)->setMinimumAmount(0));
        $this->promotionRepository
            ->method('findAuthorized')
            ->willReturn((new AuthorizedDiscountPromotion())->setDiscount(5));

        $calculated = $this->calculator->calculate($this->createCart(
            [new CartItem($product, 1)],
            promoCode: 'WINTER10',
            user: new ApiUser(),
        ));

        $this->assertSame(10, $calculated->getItems()[0]->getDiscount());
        $this->assertSame(900, $calculated->getItems()[0]->getUnitPriceWithDiscount());
    }

    private function createCategory(string $name, bool $active = true): Category
    {
        return (new Category())
            ->setName($name)
            ->setActive($active);
    }

    /**
     * @param Category[] $categories
     */
    private function createProduct(int $price, array $categories = []): Product
    {
        $product = (new Product())
            ->setName('Product')
            ->setPrice($price)
            ->setOrganization((new Organization())->setName('Organization'));

        foreach ($categories as $category) {
            $product->addCategory($category);
        }

        return $product;
    }

    /**
     * @param CartItem[] $items
     */
    private function createCart(array $items, string $promoCode = '', ?UserInterface $user = null): Cart
    {
        return new Cart(
            $items,
            (new DeliveryMethod())->setName('Delivery')->setPrice(0)->setFreeFrom(null),
            $promoCode,
            $user,
            $this->createDate(),
        );
    }

    private function createDate(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::CART_DATE);
    }
}
